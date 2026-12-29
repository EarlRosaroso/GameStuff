#!/usr/bin/env python3
# final_ranker.py
# This script is entirely self-contained. Python calculates definitive Raw Scores, Ranks,
# performs all Item Matching, and generates the final textual summary.
# Now optionally enhanced with DeepSeek R1 via OpenRouter for AI-powered recommendations.

import mysql.connector
import json
import re
from datetime import datetime
import os
import sys
import requests

# --- CONFIGURATION ---
DB_CONFIG = {
    "host": "127.0.0.1",
    "user": "root",
    "password": "",
    "database": "gamestuff"
}

# --- OpenRouter CONFIG (Zero-cost model) ---
OPENROUTER_API_KEY = os.environ.get("OPENROUTER_API_KEY", "")
MODEL_NAME = "deepseek/deepseek-r1:free"  # Reasoning model for structured output.
OPENROUTER_URL = "https://openrouter.ai/api/v1/chat/completions"

# FILE PATHS (Using relative paths)
STATS_FILE = "hero_stats.txt"
OUTPUT_FILE = "recommended_items.json"

# PYTHON SCORING PARAMETERS
WIN_RATE_WEIGHT = 1.0       
PICK_RATE_WEIGHT = 1.0      
EXISTING_SCORE_WEIGHT = 0.0

# Filter to only the top N results for the final report
TOP_N_HEROES = 10 

# ----------------------------------------------------------------

def parse_hero_stats(filepath):
    """Reads hero stats from the custom text file format and structures the data."""
    stats = {}
    if not os.path.exists(filepath):
        print(f"❌ ERROR: {filepath} not found. Exiting.", file=sys.stderr)
        sys.exit(1)
    
    with open(filepath, 'r') as f:
        lines = f.readlines()
        if not lines: return stats
        
        data_lines = lines[1:] 
        
        for line in data_lines:
            parts = [p.strip() for p in re.split(r'\t|\s{2,}', line.strip()) if p.strip()]
            
            if len(parts) >= 5: 
                hero_name = parts[0]
                try:
                    stats[hero_name] = {
                        "matches": int(parts[1].replace(',', '')),
                        "pickRate": float(parts[2].strip('%')) / 100.0,
                        "winRate": float(parts[3].strip('%')) / 100.0,
                        "banRate": float(parts[4].strip('%')) / 100.0,
                        "existingScore": float(parts[5].split()[0]) if len(parts) > 5 else 0.0 
                    }
                except (ValueError, IndexError) as e:
                    print(f"Skipping line due to data format error in {filepath}: {line.strip()}. Error: {e}", file=sys.stderr)
                    continue
        return stats

def calculate_and_filter_heroes(hero_stats):
    """Python Logic: Calculates the definitive Raw Score, ranks, and filters to the top N heroes."""
    
    processed_heroes = []
    
    for name, stats in hero_stats.items():
        raw_score = (
            (stats['winRate'] * WIN_RATE_WEIGHT) + 
            (stats['pickRate'] * PICK_RATE_WEIGHT) + 
            (stats['existingScore'] * EXISTING_SCORE_WEIGHT) 
        )
        
        processed_heroes.append({
            "hero": name,
            "investmentRank": 0,
            "breakdown": {
                "winRate": stats['winRate'],
                "pickRate": stats['pickRate'],
                "existingScore": stats['existingScore'],
                "rawScoreForRanking": raw_score, 
                "matches": stats['matches'],
            }
        })

    processed_heroes.sort(key=lambda x: x['breakdown']['rawScoreForRanking'], reverse=True)
    top_n_heroes = processed_heroes[:TOP_N_HEROES]

    for rank, hero in enumerate(top_n_heroes, 1):
        hero['investmentRank'] = rank
        
    return top_n_heroes

def find_all_item_matches(ranked_heroes, item_map):
    """Finds ALL item matches for a hero and sorts them by price descending."""
    
    final_output = []
    for hero in ranked_heroes:
        hero_name = hero['hero']
        all_matches = []

        for prefixed_id, item in item_map.items():
            if hero_name in item['tags']:
                raw_id = prefixed_id.split('-', 1)[1] if '-' in prefixed_id else prefixed_id
                all_matches.append({
                    "item_id": raw_id,
                    "name": item['name'],
                    "price": item['price'],
                    "type": item['type'] 
                })
        
        all_matches.sort(key=lambda x: x['price'], reverse=True)
        hero['recommendedItemsList'] = all_matches
        
        if all_matches:
            top_match = all_matches[0]
            hero.update({
                "item_id": top_match['item_id'],
                "recommendedItemName": top_match['name'],
                "itemPrice": top_match['price'],
                "itemType": top_match['type'] 
            })
        else:
            hero.update({
                "item_id": None,
                "recommendedItemName": "No Items Available",
                "itemPrice": 0.0,
                "itemType": None
            })

        final_output.append(hero)

    return final_output

def generate_heuristic_summary(top_hero_data):
    """Original Python heuristic fallback summary."""
    if not top_hero_data:
        return "Analysis complete, but no heroes met the investment criteria."
        
    hero = top_hero_data['hero']
    breakdown = top_hero_data['breakdown']
    
    win_rate_percent = f"{breakdown['winRate'] * 100:.2f}%"
    pick_rate_percent = f"{breakdown['pickRate'] * 100:.2f}%"
    existing_score = f"{breakdown['existingScore']:.2f}"
    
    summary_phrases = []
    
    if breakdown['winRate'] > 0.55:
        summary_phrases.append(f"The top-ranked hero is **{hero}**, driven by a powerful win rate of {win_rate_percent} and a high pick rate of {pick_rate_percent}.")
    elif breakdown['winRate'] > 0.52:
        summary_phrases.append(f"The list is spearheaded by **{hero}**, showing strong recent performance with a {win_rate_percent} win rate, suggesting room for price growth.")
    elif breakdown['pickRate'] > 0.10:
        summary_phrases.append(f"**{hero}** leads the board with a high visibility pick rate ({pick_rate_percent}), combining strong current performance with an opportunity for future market capitalization.")
    else:
        summary_phrases.append(f"The analysis prioritizes high-impact heroes like **{hero}**, focusing on candidates with strong weighted performance.")
        
    summary_phrases.append(f"Overall, the list targets high-potential heroes based purely on their current performance metrics for maximum return potential.")
    
    return " ".join(summary_phrases)

def generate_deepseek_summary(top_hero_data):
    """Uses DeepSeek R1 (via OpenRouter) to generate a textual recommendation summary."""
    if not top_hero_data:
        return "Analysis complete, but no heroes met the investment criteria."

    hero = top_hero_data['hero']
    breakdown = top_hero_data['breakdown']
    items = top_hero_data.get('recommendedItemsList', [])[:3]

    input_data = {
        "hero": hero,
        "winRate": breakdown['winRate'],
        "pickRate": breakdown['pickRate'],
        "existingScore": breakdown['existingScore'],
        "matches": breakdown['matches'],
        "topItems": [{"name": i['name'], "price": i['price']} for i in items]
    }

    prompt = f"""
You are a game investment analyst. Based on the following hero stats, generate
a short, insightful summary and recommendation suitable for a "AI-powered
recommendations" section:

{json.dumps(input_data, indent=2)}
    """

    headers = {
        "Authorization": f"Bearer {OPENROUTER_API_KEY}",
        "Content-Type": "application/json"
    }

    payload = {
        "model": MODEL_NAME,
        "messages": [{"role": "user", "content": prompt}],
        "max_tokens": 200,
        "temperature": 0.7
    }

    try:
        response = requests.post(OPENROUTER_URL, headers=headers, json=payload)
        response.raise_for_status()
        data = response.json()
        summary = data['choices'][0]['message']['content']
        return summary.strip()
    except Exception as e:
        print(f"❌ ERROR: DeepSeek summary generation failed: {e}", file=sys.stderr)
        return generate_heuristic_summary(top_hero_data)

def run_analysis():
    """Main function to orchestrate all Python work."""
    print("--- DOTA 2 INVESTMENT ENGINE (100% Python, Optional DeepSeek R1) ---")

    print("[1/3] Loading hero stats...")
    hero_stats = parse_hero_stats(STATS_FILE)
    if not hero_stats:
        print("No hero data available. Exiting.", file=sys.stderr)
        return
        
    ranked_heroes = calculate_and_filter_heroes(hero_stats)
    print(f"[2/3] Python calculated ranks and filtered to the Top {len(ranked_heroes)}.")
    if not ranked_heroes:
        print("No heroes passed the initial filtering. Exiting.", file=sys.stderr)
        return

    print("[3/3] Attempting to connect to database and load items...")
    item_map = {}
    conn = None
    
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor(dictionary=True)
        print("   -> Connection successful.")

        try:
            sql_steam = (
                "SELECT id, name, tags, price FROM market_items "
                "WHERE bot_status = 'holding' AND is_sold = 0 AND trade_locked_until < NOW()"
            )
            cursor.execute(sql_steam)
            market_items = cursor.fetchall()
            print(f"   -> Found {len(market_items)} eligible items in 'market_items'.")
            for item in market_items:
                item_tags = item['tags'] if item['tags'] is not None else ""
                item_map[f"market-{item['id']}"] = { 
                    "name": item['name'], 
                    "price": item['price'], 
                    "tags": item_tags,
                    "type": "market" 
                }
        except mysql.connector.Error as e:
            print(f"❌ ERROR: SQL Query 1 ('market_items') failed: {e}", file=sys.stderr)

        try:
            sql_auction = "SELECT id, name, tags, starting_bid FROM auction_items WHERE bot_status = 'holding' AND is_sold = 0 AND listing_status = 1"
            cursor.execute(sql_auction)
            auction_items = cursor.fetchall()
            print(f"   -> Found {len(auction_items)} eligible items in 'auction_items'.")
            for item in auction_items:
                item_tags = item['tags'] if item['tags'] is not None else ""
                item_map[f"auction-{item['id']}"] = { 
                    "name": item['name'], 
                    "price": item['starting_bid'], 
                    "tags": item_tags,
                    "type": "auction" 
                }
        except mysql.connector.Error as e:
            print(f"❌ ERROR: SQL Query 2 ('auction_items') failed: {e}", file=sys.stderr)
        
        cursor.close()
        
    except mysql.connector.Error as e:
        print(f"❌ FATAL ERROR: Could not connect to database. Error: {e}", file=sys.stderr)
        return
    finally:
        if conn and conn.is_connected():
            conn.close()
            print("   -> Database connection closed.")

    print(f"   -> Total eligible items loaded for matching: {len(item_map)}")
    if not item_map:
        print("⚠️ WARNING: No eligible items were loaded from either table.", file=sys.stderr)
        
    final_ranked_and_matched_heroes = find_all_item_matches(ranked_heroes, item_map)
    
    summary_text = generate_deepseek_summary(final_ranked_and_matched_heroes[0] if final_ranked_and_matched_heroes else None)
    
    final_output_data = {
        "patch_date": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "summary": summary_text,
        "recommended_heroes": final_ranked_and_matched_heroes
    }

    try:
        with open(OUTPUT_FILE, "w", encoding="utf-8") as f:
            json.dump(final_output_data, f, indent=2, ensure_ascii=False)

        print(f"\n[4/4] ✅ Done! Saved complete analysis to → {OUTPUT_FILE}")
        print("\n--- GENERATED SUMMARY (DeepSeek R1 / Python Fallback) ---")
        print(summary_text)
        print("------------------------------------------\n")
    except Exception as e:
        print(f"❌ ERROR: Could not save final JSON output: {e}", file=sys.stderr)
            
if __name__ == "__main__":
    run_analysis()
