#!/bin/bash
PROJECT_NAME="sys_portal12"
SERVICE_NAME="console"
COMPOSE_FILES="-f docker-compose.composer.yml"
NAME="$(basename "$PWD")-console-run"

echo $NAME;
CONTAINER_ID=$(sudo docker container ls --filter name=$NAME --format "{{.ID}}")
echo $CONTAINER_ID;
#if [ -n "$CONTAINER_ID" ]; then
#    echo "Console is fined at $CONTAINER_ID pendding for attached"
#    if [ -z "$(sudo docker ps -q --filter "id=$CONTAINER_ID")" ]; then
#        echo "Pendding for start container . . ."
#        sudo docker compose -p "$PROJECT_NAME" $COMPOSE_FILES start "$SERVICE_NAME"
#    fi
#    sudo docker compose -p "$PROJECT_NAME" $COMPOSE_FILES exec "$SERVICE_NAME" bash
#else
    echo "creating console . . ."
    sudo docker compose -p "$PROJECT_NAME" $COMPOSE_FILES run --rm "$SERVICE_NAME" bash
#fi
