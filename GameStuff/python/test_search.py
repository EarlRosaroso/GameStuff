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


def item(id, name, rarity):
    return {'id': id, 'name': name, 'tags': None, 'rarity': rarity, 'appid': 570, 'cost_value': 100}


def search(query, market_items):
    """Runs search.py with a fake database and no network, and returns the names it found."""
    conn = mock.MagicMock()
    conn.cursor.return_value.fetchall.side_effect = [market_items, []]  # market, then auction
    out = io.StringIO()
    with mock.patch('mysql.connector.connect', return_value=conn), \
            mock.patch('requests.post', side_effect=requests.exceptions.ConnectionError), \
            mock.patch('time.sleep'), \
            mock.patch('sys.argv', ['search.py', query]), \
            contextlib.redirect_stdout(out):
        runpy.run_path(SEARCH)
    return [found['name'] for found in json.loads(out.getvalue())]


class ItemWithoutRarityTest(unittest.TestCase):
    def test_other_items_are_still_found(self):
        items = [item(1, 'Golden Baby Roshan', None), item(2, 'Dragonclaw Hook', 'Immortal Wearable')]
        self.assertEqual(search('dragonclaw hook', items), ['Dragonclaw Hook'])

    def test_it_is_found_by_name(self):
        items = [item(1, 'Golden Baby Roshan', None), item(2, 'Dragonclaw Hook', 'Immortal Wearable')]
        self.assertEqual(search('golden baby roshan', items), ['Golden Baby Roshan'])


if __name__ == '__main__':
    unittest.main()
