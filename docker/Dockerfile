FROM python:slim-bullseye as python

RUN sed -i 's/deb\.debian\.org/archive\.debian\.org/g' /etc/apt/sources.list
RUN cat /etc/apt/sources.list
RUN apt-get update && apt-get install -y python2.7 python-is-python2 curl

RUN curl https://bootstrap.pypa.io/pip/2.7/get-pip.py | python2

RUN mkdir -p /app/

COPY src/requirements.txt /app/requirements.txt
RUN python2 -m pip install -r /app/requirements.txt

COPY src /app

WORKDIR /app/
CMD ["python2", "/app/simpleapi.py"]
