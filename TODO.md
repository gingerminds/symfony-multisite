# TODO

## Accès aux sites : suites possibles

- [ ] Attribuer les sites via l'API (`POST` / `PATCH /api/users`) : aujourd'hui, seulement par le
      formulaire admin.
- [ ] Filtrage imposé de la liste des utilisateurs (un admin limité ne voit que les utilisateurs
      partageant un de ses sites) : demande un point d'extension du core sur les listes et le
      `ResourceVoter` plutôt qu'une surcharge de ses services dans le multisite.
