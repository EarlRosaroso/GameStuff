import contextlib
import io
import json
import runpy
import sys
import unittest
from pathlib import Path
from unittest import mock

SEARCH = str(Path(__file__).with_name('search.py'))


def search(query, market, auction, text_score):
    """Run search.py on the given rows, with no database, network or installed packages."""
    mysql = mock.MagicMock()
    mysql.connector.Error = type('Error', (Exception,), {})
    cursor = mysql.connector.connect.return_value.cursor.return_value
    cursor.fetchall.side_effect = [market, auction]

    fuzz = mock.MagicMock()
    fuzz.fuzz.partial_ratio.side_effect = lambda needle, text: text_score if needle in text else 0

    requests = mock.MagicMock()
    requests.exceptions.RequestException = type('RequestException', (Exception,), {})

    # Score every item the script sends, so the AI results are merged too
    def rank(url, **request):
        texts = json.loads(request['json']['messages'][1]['content'].split('Items:\n')[1])
        content = json.dumps([{'item': text, 'score': 1.0} for text in texts])
        return mock.MagicMock(**{'json.return_value': {'choices': [{'message': {'content': content}}]}})
    requests.post.side_effect = rank

    modules = {'mysql': mysql, 'mysql.connector': mysql.connector, 'thefuzz': fuzz, 'requests': requests}
    output = io.StringIO()
    with mock.patch.dict(sys.modules, modules), mock.patch.object(sys, 'argv', [SEARCH, query]), \
            contextlib.redirect_stdout(output):
        runpy.run_path(SEARCH)
    return json.loads(output.getvalue())


def row(name, cost):
    return {'id': 7, 'name': name, 'tags': '', 'rarity': 'Rare', 'appid': 570, 'cost_value': cost}


class SharedIdTest(unittest.TestCase):
    def test_market_and_auction_items_with_the_same_id_are_both_returned(self):
        # 100 is found by the text match, 50 only once the AI score replaces it
        for text_score in (100, 50):
            with self.subTest(text_score=text_score):
                results = search('hook', [row('Golden Hook', 50)], [row('Silver Hook', 20)], text_score)

                self.assertEqual(
                    [(r['id'], r['type'], r['name'], r['cost']) for r in results],
                    [(7, 'market', 'Golden Hook', 50), (7, 'auction', 'Silver Hook', 20)],
                )


if __name__ == '__main__':
    unittest.main()
