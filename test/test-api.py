from base64 import b64decode
import filecmp, itertools, os

import pytest
import requests


formats = ['ber', 'bhg', 'bri', 'rzd', 'cds', 'csv', 'dge', 'dlm', 'dup', 'lin', 'pbn', 'txt']
format_files = ['test.' + f for f in formats] + ['test-jfr.pbn']
test_data = [(d[0], d[1], d[1] == 'test-jfr.pbn') for d in itertools.product(format_files, format_files)]

API_URL = os.getenv('DEALCONVERT_API_URL', 'http://localhost:8044/')

@pytest.mark.parametrize("input_file, output_file, jfr_only", test_data)
def test_api(input_file, output_file, jfr_only):
    input_path = os.path.join(os.path.dirname(__file__), 'data', input_file)
    input_format = input_path.split('.')[-1]
    output_path = os.path.join(os.path.dirname(__file__), 'tmp', output_file)
    output_format = output_path.split('.')[-1]
    ref_path = os.path.join(os.path.dirname(__file__), 'data', output_file)
    if os.path.exists(output_path):
        os.remove(output_path)
    params = {
        'analyze': 1
    }
    if jfr_only:
        params['jfr'] = 1
    with open(input_path, 'rb') as input_file:
        r = requests.post(
            API_URL.strip('/') + '/%s/%s' % (input_format, output_format),
            params=params,
            data=input_file.read())
    response = r.json()
    with open(output_path, 'wb') as output_file:
        output_file.write(b64decode(response[output_format]['content']))
    assert filecmp.cmp(output_path, ref_path)
