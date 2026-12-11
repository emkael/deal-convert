FROM python:slim-bullseye as python

RUN sed -i 's/deb\.debian\.org/archive\.debian\.org/g' /etc/apt/sources.list
RUN cat /etc/apt/sources.list
RUN apt-get update && apt-get install -y python2.7 python-is-python2 curl wget

RUN curl https://bootstrap.pypa.io/pip/2.7/get-pip.py | python2

RUN wget https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6.1-3/wkhtmltox_0.12.6.1-3.bullseye_amd64.deb && \
    (dpkg -i wkhtmltox_0.12.6.1-3.bullseye_amd64.deb || apt-get -f -y install) && \
    rm wkhtmltox_0.12.6.1-3.bullseye_amd64.deb

RUN mkdir -p /app/

COPY src/requirements.txt /app/requirements.txt
RUN python2 -m pip install -r /app/requirements.txt

COPY src /app

WORKDIR /app/
CMD ["python2", "/app/simpleapi.py"]
