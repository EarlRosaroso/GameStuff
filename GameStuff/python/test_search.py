# Run with: python -m unittest test_search (needs the packages listed under "AI search" in the README)
import contextlib
import io
import json
import runpy
import sqlite3
import unittest
from pathlib import Path
from unittest import mock

import requests

SEARCH = str(Path(__file__).with_name('search.py'))


def item(id, name, rarity, cost=100):
    return {'id': id, 'name': name, 'tags': None, 'rarity': rarity, 'appid': 570, 'cost_value': cost}


def rank_all(url, **request):
    """Answers like the AI service, with the top score for every item it was sent."""
    texts = json.loads(request['json']['messages'][1]['content'].split('Items:\n')[1])
    content = json.dumps([{'item': text, 'score': 1.0} for text in texts])
    return mock.Mock(**{'json.return_value': {'choices': [{'message': {'content': content}}]}})


def search(query, market_items, auction_items=(), ai=requests.exceptions.ConnectionError):
    """Runs search.py with a fake database and no network, and returns the items it found."""
    conn = mock.MagicMock()
    conn.cursor.return_value.fetchall.side_effect = [market_items, list(auction_items)]
    out = io.StringIO()
    with mock.patch('mysql.connector.connect', return_value=conn), \
            mock.patch('requests.post', side_effect=ai), \
            mock.patch('time.sleep'), \
            mock.patch('sys.argv', ['search.py', query]), \
            contextlib.redirect_stdout(out):
        runpy.run_path(SEARCH)
    return json.loads(out.getvalue())


def names(found):
    return [item['name'] for item in found]


class ItemWithoutRarityTest(unittest.TestCase):
    def test_other_items_are_still_found(self):
        items = [item(1, 'Golden Baby Roshan', None), item(2, 'Dragonclaw Hook', 'Immortal Wearable')]
        self.assertEqual(names(search('dragonclaw hook', items)), ['Dragonclaw Hook'])

    def test_it_is_found_by_name(self):
        items = [item(1, 'Golden Baby Roshan', None), item(2, 'Dragonclaw Hook', 'Immortal Wearable')]
        self.assertEqual(names(search('golden baby roshan', items)), ['Golden Baby Roshan'])


class SharedIdTest(unittest.TestCase):
    def check_both_are_found(self, query, **options):
        found = search(query, [item(7, 'Golden Hook', 'Rare', 50)], [item(7, 'Silver Hook', 'Rare', 20)], **options)
        self.assertEqual(
            [(i['id'], i['type'], i['name'], i['cost']) for i in found],
            [(7, 'market', 'Golden Hook', 50), (7, 'auction', 'Silver Hook', 20)],
        )

    def test_market_and_auction_items_are_both_found_by_text(self):
        self.check_both_are_found('hook')

    def test_market_and_auction_items_are_both_found_by_the_ai(self):
        self.check_both_are_found('zzzz', ai=rank_all)


class DashboardItemsTest(unittest.TestCase):
    PAST, FUTURE = '2026-01-01 00:00:00', '2026-03-01 00:00:00'

    def search_tables(self, market, auction):
        """Runs search.py on SQLite tables, so its WHERE rules apply, and returns the names it found."""
        db = sqlite3.connect(':memory:')
        db.row_factory = lambda cursor, row: {column[0]: value for column, value in zip(cursor.description, row)}
        db.create_function('NOW', 0, lambda: '2026-02-01 00:00:00')
        columns = 'id INTEGER PRIMARY KEY, name, tags, rarity, appid DEFAULT 570, bot_status, trade_locked_until, takedown_reason'
        db.execute(f'CREATE TABLE market_items ({columns}, price DEFAULT 100)')
        db.execute(f'CREATE TABLE auction_items ({columns}, starting_bid DEFAULT 100, listing_status)')
        db.executemany('INSERT INTO market_items (id, name, bot_status, trade_locked_until, takedown_reason) VALUES (?, ?, ?, ?, ?)',
                       [(id, *row, *[None] * (4 - len(row))) for id, row in enumerate(market, 1)])
        db.executemany('INSERT INTO auction_items (id, name, bot_status, trade_locked_until, listing_status, takedown_reason) VALUES (?, ?, ?, ?, ?, ?)',
                       [(id, *row, *[None] * (5 - len(row))) for id, row in enumerate(auction, 101)])

        conn = mock.Mock(**{'cursor.return_value': db.cursor()})
        out = io.StringIO()
        with contextlib.closing(db), \
                mock.patch('mysql.connector.connect', return_value=conn), \
                mock.patch('requests.post', side_effect=requests.exceptions.ConnectionError), \
                mock.patch('time.sleep'), \
                mock.patch('sys.argv', ['search.py', 'hook']), \
                contextlib.redirect_stdout(out):
            runpy.run_path(SEARCH)
        return sorted(found['name'] for found in json.loads(out.getvalue()))

    def test_listed_items_are_found(self):
        market = [('Hook held', 'holding', self.PAST), ('Hook trading', 'trading', self.PAST)]
        auction = [('Hook open auction', 'holding', self.PAST, 1)]
        self.assertEqual(self.search_tables(market, auction), ['Hook held', 'Hook open auction', 'Hook trading'])

    def test_trade_locked_items_are_not_found(self):
        market = [('Hook locked', 'holding', self.FUTURE), ('Hook without a date', 'holding', None)]
        auction = [('Hook locked auction', 'holding', self.FUTURE, 1), ('Hook auction without a date', 'holding', None, 1)]
        self.assertEqual(self.search_tables(market, auction), [])

    def test_closed_auctions_are_not_found(self):
        self.assertEqual(self.search_tables([], [('Hook closed', 'holding', self.PAST, 0)]), [])

    def test_taken_down_items_are_not_found(self):
        market = [('Hook taken down', 'holding', self.PAST, 'Fake name'), ('Hook held', 'holding', self.PAST)]
        auction = [('Hook taken down auction', 'holding', self.PAST, 1, 'Fake name')]
        self.assertEqual(self.search_tables(market, auction), ['Hook held'])

    def test_items_with_another_status_are_not_found(self):
        market = [('Hook pending', 'pending', self.PAST)]
        auction = [('Hook trading auction', 'trading', self.PAST, 1)]
        self.assertEqual(self.search_tables(market, auction), [])


if __name__ == '__main__':
    unittest.main()
