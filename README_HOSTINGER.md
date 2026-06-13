# Valle Sereno en Hostinger

Esta carpeta contiene la version PHP + MySQL pensada para publicarse en Hostinger dentro de `/app`.

## Instalacion rapida

1. En Hostinger crea una base de datos MySQL para `vallesereno.com`.
2. Copia `config.local.example.php` como `config.local.php`.
3. Llena en `config.local.php`:
   - `DB_HOST`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `SETUP_TOKEN`
   - `ADMIN_USER`
   - `ADMIN_PASSWORD`
4. Sube esta carpeta a `public_html/app`.
5. Abre:

```text
https://www.vallesereno.com/app/setup.php?token=TU_SETUP_TOKEN
```

6. Cuando termine, cambia `SETUP_ENABLED` a `false`.
7. Entra a:

```text
https://www.vallesereno.com/app/
```

## GitHub + Hostinger

Si usas el despliegue por Git de Hostinger, conecta el repositorio privado y apunta el directorio a `public_html/app`.

No subas `config.local.php` a GitHub.
