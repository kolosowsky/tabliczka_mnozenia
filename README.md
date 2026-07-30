# Nauka tabliczki mnożenia (PHP + MySQL)

Prosty test z 20 losowych zadań (mnożenie i/lub dzielenie bez reszty) w zakresie 1..10 (wynik 0–100). Po wysłaniu odpowiedzi wynik jest zapisywany w MySQL jako JSON i dostępny na podstronie wyników.

## Wymagania

- PHP 8.1+ (zalecane 8.2+)
- MySQL 5.7+ / MariaDB (JSON w MySQL najlepiej 5.7+)

## Instalacja bazy

1. Utwórz bazę i tabelę:
   - uruchom skrypt `schema.sql` w MySQL.
2. Skopiuj konfigurację:
   - `config.sample.php` → `config.php` i uzupełnij dane dostępowe.
3. (Opcjonalnie) ustaw limit czasu:
   - w `config.php` pole `test_time_limit_seconds` (domyślnie 900 = 15 minut).

## Uruchomienie lokalnie

W katalogu projektu:

```bash
php -S 127.0.0.1:8000
```

Potem otwórz:

- `http://127.0.0.1:8000/index.php` — test
- `http://127.0.0.1:8000/index.php?mode=mul` — mnożenie
- `http://127.0.0.1:8000/index.php?mode=div` — dzielenie (bez reszty)
- `http://127.0.0.1:8000/index.php?mode=mix` — mieszany
- `http://127.0.0.1:8000/results.php` — lista wyników
