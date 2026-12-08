# Los trabajos de serverplusa (captura continua y recalibrado): la imagen de PHP de la web (php/Dockerfile, que se
# construye antes con «docker compose build app») con lo que necesitan los guiones: bash, GNU date y tar, xz, python3
# (podar-acumulado.py, eta-report.py), flock, git y gh (subir el archivo a las releases del motor) y la zona horaria.
FROM bideplus-php:8.3

RUN apk add --no-cache bash coreutils findutils tar xz python3 util-linux-misc git github-cli curl tzdata

COPY php.ini /usr/local/etc/php/conf.d/zz-trabajos.ini

ENV TZ=Europe/Madrid
