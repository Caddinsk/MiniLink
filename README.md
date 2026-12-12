# MiniLink

<p>
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.1+-00D4FF?style=flat-square&logo=php&logoColor=white" />
  <img alt="SQLite" src="https://img.shields.io/badge/Database-SQLite-2DD4BF?style=flat-square&logo=sqlite&logoColor=white" />
  <img alt="License" src="https://img.shields.io/badge/License-MIT-ffffff?style=flat-square" />
</p>

> 🇧🇷 **Encurtador de URLs minimalista em PHP 8 puro + SQLite** (zero frameworks, zero Composer) com contador de cliques, aliases personalizados, API JSON e interface web Dark Noir.  
> 🇺🇸 **Self-hosted minimalist URL shortener in pure PHP 8 + SQLite** (zero frameworks) featuring click tracking, custom aliases, JSON API, and a clean Dark Noir web UI.

## Rodar Localmente / Run Locally

```bash
php -S localhost:8000 -t public
```

### API JSON
```bash
curl -X POST http://localhost:8000/api/shorten \
  -H "Content-Type: application/json" \
  -d '{"url":"https://github.com/Caddinsk/WinCenter","code":"wincenter"}'
```

## Testes / Tests
```bash
php tests/ShortenerTest.php
```

## Licença / License
MIT — Copyright (c) 2026 Caddinsk.
