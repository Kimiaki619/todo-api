FROM php:8.2-cli

# 必要なパッケージをインストール
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    --no-install-recommends \
    && rm -rf /var/lib/apt/lists/*

# Composer をインストール(pythonのpipのようなもの)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
