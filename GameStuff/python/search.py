#!/usr/bin/env python3
# search_final_ai.py
# FINAL VERSION: Supports Type Filtering (Market/Auction), Hero Aliases, and unified Cost filtering (Price/Starting Bid).

import os
import sys
import json
import re
import mysql.connector
from thefuzz import fuzz
import requests 
import time 

# --- DB CONFIG ---
DB_HOST = '127.0.0.1'
DB_USER = 'root'
DB_PASSWORD = ''
DB_NAME = 'gamestuff'

# --- OpenRouter CONFIG (Zero-cost model) ---
OPENROUTER_API_KEY = os.environ.get("OPENROUTER_API_KEY", "")
MODEL_NAME = "deepseek/deepseek-r1:free" # Reasoning model for high-quality structured output.
OPENROUTER_URL = "https://openrouter.ai/api/v1/chat/completions"

# --- Thresholds and Limits ---
FUZZY_THRESHOLD = 75 
AI_SCORE_THRESHOLD = 0.60 
TOP_K = 10
SEMANTIC_CANDIDATE_LIMIT = 50 
MAX_RETRIES = 3 

# --- TYPE KEYWORDS ---
AUCTION_KEYWORDS = ['auction', 'auctions', 'bid']
MARKET_KEYWORDS = ['market', 'store', 'sell', 'price'] # Added 'price' as a potential market indicator

# --- HERO ALIASES ---
HERO_ALIAS_MAPPING = {
    'dragon_knight': 'Dragon Knight', 'dk': 'Dragon Knight', 'davion': 'Dragon Knight',
    'pudge': 'Pudge', 'butcher': 'Pudge',
    'invoker': 'Invoker', 'carl': 'Invoker',
    'jugg': 'Juggernaut', 'juggernaut': 'Juggernaut', 'jug': 'Juggernaut', 
    'lycan': 'Lycan', 'banehallow': 'Lycan',
    'am': 'Anti-Mage', 'antimage': 'Anti-Mage', 'anti mage': 'Anti-Mage'
}

CANONICAL_HERO_NAMES = set(HERO_ALIAS_MAPPING.values())

temp_aliases = HERO_ALIAS_MAPPING.copy()
for name in CANONICAL_HERO_NAMES:
    lower_name = name.lower()
    temp_aliases[lower_name] = name
    simple_name = re.sub(r'[\s-]', '', lower_name)
    temp_aliases[simple_name] = name
    
HERO_ALIASES = temp_aliases 

def detect_hero_from_tags(tags):
    """Detects hero name from item tags based on aliases."""
    for tag in tags:
        lower_tag = tag.lower()
        if lower_tag in HERO_ALIASES:
            return HERO_ALIASES[lower_tag]
    return None

def detect_hero_in_query(query):
    """Detects canonical hero name in the raw query."""
    for name in CANONICAL_HERO_NAMES:
        pattern = r'\b' + re.escape(name.lower()) + r'\b'
        if re.search(pattern, query):
            return name
    return None

def connect_db():
    """Initializes and returns DB connection and cursor."""
    try:
        conn = mysql.connector.connect(
            host=DB_HOST,
            user=DB_USER,
            password=DB_PASSWORD,
            database=DB_NAME,
            time_zone='+08:00' # Same as the web app (Asia/Manila), so NOW() matches its trade lock times
        )
        return conn, conn.cursor(dictionary=True)
    except mysql.connector.Error as e:
        print(f"DB Connection Error: {e}", file=sys.stderr)
        sys.exit(1)

# --- MAIN EXECUTION START ---

conn, cursor = connect_db()

if len(sys.argv) < 2:
    print("[]")
    cursor.close()
    conn.close()
    sys.exit(0)

query = sys.argv[1].strip()

# --- STEP 1: Fetch and Unify Items from both tables ---

# Helper function to fetch and tag the items the dashboard shows (same rules as DashboardController)
def fetch_and_tag(table_name, item_type):
    try:
        if item_type == 'market':
            # Market items have 'price', alias 'price' as 'cost_value'
            cost_column = 'price'
            listed = "bot_status IN ('holding','trading')"
        else:
            # Auction items have 'starting_bid', alias 'starting_bid' as 'cost_value'
            cost_column = 'starting_bid'
            listed = "bot_status = 'holding' AND listing_status = 1"

        # Select standard columns, and alias the relevant cost column as 'cost_value'
        cursor.execute(f"""
            SELECT id, name, tags, rarity, appid, {cost_column} as cost_value
            FROM {table_name}
            WHERE {listed} AND takedown_reason IS NULL AND trade_locked_until < NOW()
        """)
        fetched_items = cursor.fetchall()
        
        for item in fetched_items:
            item['type'] = item_type
            # Create a unified 'cost' field for filtering and display
            item['cost'] = item['cost_value']
            # Ensure cost is a number for sorting, defaulting to 0 if None
            item['cost'] = item['cost'] if item['cost'] is not None else 0
            del item['cost_value'] # Clean up the alias column
        
        return fetched_items
    except mysql.connector.Error as e:
        print(f"Warning: Could not fetch from {table_name}: {e}", file=sys.stderr)
        return []

# Fetch from steam_items (Market) and auction_items (Auction)
market_items = fetch_and_tag('market_items', 'market')
auction_items = fetch_and_tag('auction_items', 'auction')

items = market_items + auction_items
filtered_items = items # Start with all items

# --- STEP 2: Detect Filters (Cost, Type, Hero) and prepare query ---

price_limit = None
price_operator = None
type_filter = None

query_lower = query.lower()
query_for_search = query_lower 

# Detect Cost Filter (Under/Over)
match_under = re.search(r'\b(under|below|less than)\s*(\d+)', query_lower)
match_over = re.search(r'\b(over|above|more than)\s*(\d+)', query_lower)

if match_under:
    price_limit = int(match_under[2])
    price_operator = '<='
    query_for_search = re.sub(r'\b(under|below|less than)\s*\d+', '', query_for_search).strip()
elif match_over:
    price_limit = int(match_over[2])
    price_operator = '>='
    query_for_search = re.sub(r'\b(over|above|more than)\s*\d+', '', query_for_search).strip()


# Detect Type Filter (Auction/Market)
type_match_found = False
for keyword in AUCTION_KEYWORDS:
    pattern = r'\b' + re.escape(keyword) + r'\b'
    if re.search(pattern, query_for_search):
        type_filter = 'auction'
        query_for_search = re.sub(pattern, '', query_for_search).strip()
        type_match_found = True
        break

if not type_match_found:
    for keyword in MARKET_KEYWORDS:
        pattern = r'\b' + re.escape(keyword) + r'\b'
        if re.search(pattern, query_for_search):
            type_filter = 'market'
            query_for_search = re.sub(pattern, '', query_for_search).strip()
            break

# --- STEP 3: Apply Filters (Cost and Type) ---

# Apply Cost Filter
if price_limit is not None:
    filtered_items = [
        item for item in filtered_items if
        (item['cost'] <= price_limit if price_operator == '<=' else item['cost'] >= price_limit)
    ]

# Apply Type Filter
if type_filter:
    filtered_items = [item for item in filtered_items if item['type'] == type_filter]


# Apply Hero Alias Replacement (must happen before Hero Detection)
for alias, hero_name in HERO_ALIASES.items():
    pattern = r'\b' + re.escape(alias) + r'\b'
    query_for_search = re.sub(pattern, hero_name.lower(), query_for_search)

# Detect Hero Filter
required_hero = detect_hero_in_query(query_for_search)

# Apply Hero Filter
if required_hero:
    for item in filtered_items:
        tagsArray = [t.strip() for t in (item['tags'] or '').split(',')]
        item['detected_hero'] = detect_hero_from_tags(tagsArray)

    filtered_items = [
        item for item in filtered_items
        if (item.get('detected_hero') or '').lower() == required_hero.lower()
    ]

    # Remove the hero name from the query before running the semantic search
    query_for_search = re.sub(r'\b' + re.escape(required_hero.lower()) + r'\b', '', query_for_search).strip()

# --- STEP 4: Build searchable text (includes 'type') ---
APPID_MAP = {570: 'Dota 2', 730: 'CS:GO', 7300: 'CS2'}

for item in filtered_items:
    tagsArray = [t.strip() for t in (item['tags'] or '').split(',')]
    genericWords = ['Standard']
    hero = item.get('detected_hero')
    if not hero and item['appid'] == 570:
        hero = detect_hero_from_tags(tagsArray)

    filteredTags = [t for t in tagsArray if t.lower() not in (g.lower() for g in genericWords)]

    search_text_parts = [item['rarity'] or '', item['name']] + filteredTags + ([hero] if hero else []) + [APPID_MAP.get(item['appid'], str(item['appid']))] + [item['type']] 
    item['search_text'] = ' '.join(list(dict.fromkeys(search_text_parts))).strip()


# --- 5. Hybrid Search: Fuzzy Pre-filter and Semantic AI Ranking ---
fuzzy_scored = []
if query_for_search:
    for item in filtered_items:
        ratio = fuzz.partial_ratio(query_for_search.lower(), item['search_text'].lower())
        fuzzy_scored.append((item, ratio / 100))
else:
    fuzzy_scored = [(item, 1.0) for item in filtered_items]

fuzzy_scored.sort(key=lambda x: x[1], reverse=True)
semantic_candidates = fuzzy_scored[:SEMANTIC_CANDIDATE_LIMIT]

semantic_results = []
if query_for_search and semantic_candidates: 
    # AI Logic (Same as before, relying on DeepSeek R1)
    try:
        candidates_text = [item['search_text'] for item, score in semantic_candidates]

        prompt = (
            f"You are an assistant that ranks marketplace items by how well they match a user's search query.\n\n"
            f"Query: '{query_for_search}'\n\n"
            f"Rate each of the following items from 0.0 to 1.0 for how relevant it is to the query.\n"
            f"Respond with JSON only in this format: [{{'item': '...', 'score': 0.0}}, ...]"
        )

        for attempt in range(MAX_RETRIES):
            try:
                response = requests.post(
                    OPENROUTER_URL,
                    headers={
                        "Authorization": f"Bearer {OPENROUTER_API_KEY}",
                        "Content-Type": "application/json"
                    },
                    json={
                        "model": MODEL_NAME,
                        "messages": [
                            {"role": "system", "content": "You are a ranking model that outputs JSON only."},
                            {"role": "user", "content": prompt + "\n\nItems:\n" + json.dumps(candidates_text, ensure_ascii=False)}
                        ],
                        "max_tokens": 512
                    },
                    timeout=45
                )
                response.raise_for_status()

                data = response.json()
                content = data.get("choices", [{}])[0].get("message", {}).get("content", "").strip()

                if not content:
                    raise Exception("Model returned empty content.")

                try:
                    content = re.sub(r'```json|```', '', content).strip()
                    scores = json.loads(content.replace("'", '"'))
                    
                    score_map = {s.get('item'): float(s.get('score', 0)) for s in scores}
                    
                    for item, fuzzy_score in semantic_candidates:
                        item_text = item['search_text']
                        score = score_map.get(item_text)

                        if score is not None and score >= AI_SCORE_THRESHOLD:
                            semantic_results.append((item, score))
                    
                    break
                    
                except json.JSONDecodeError:
                    if attempt < MAX_RETRIES - 1:
                        time.sleep(2 ** attempt)
                    
            except requests.exceptions.RequestException as e:
                if attempt < MAX_RETRIES - 1:
                    time.sleep(2 ** attempt)
            except Exception as e:
                break

    except Exception as e:
        pass


# --- 6. Combine and Output ---
# Market and auction items come from two tables, so an id alone can belong to one of each
combined = {}
for item, score in fuzzy_scored:
    combined[(item['type'], item['id'])] = (item, score)

for item, score in semantic_results:
    key = (item['type'], item['id'])
    # The higher score always wins (Fuzzy vs. Semantic)
    if key not in combined or combined[key][1] < score:
        combined[key] = (item, score)

# FINAL SORTING: Prioritize by 1) Score (x[1]) and then 2) Cost (x[0]['cost'])
# This ensures that for items with the same high relevance, the more expensive one shows first.
final_results = sorted(combined.values(), key=lambda x: (x[1], x[0]['cost']), reverse=True)

final_output = [r[0] for r in final_results if r[1] >= AI_SCORE_THRESHOLD][:TOP_K]
print(json.dumps(final_output, ensure_ascii=False))

# --- Close DB ---
cursor.close()
conn.close()
