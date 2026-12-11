Run tests natively (via python2):

`cd ../src/ && python2 -m pytest ../test/test-py2.py`

Run HTTP API tests (via Python3 + requests):

 * spin up the `src/simpleapi.py` however you manage to do
 * `DEALCONVERT_API_URL=[API URL] pytest test-api.py`
