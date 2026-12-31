# Run with: python -m unittest test_search (needs the packages listed under "AI search" in the README)
import contextlib
import io
import json
import runpy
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


if __name__ == '__main__':
    unittest.main()
