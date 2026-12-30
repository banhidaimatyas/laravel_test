### Bejegyzések lekérése és hitelesítés (6 eset)

**Listázás és lapozás** · `PostRetrievalTest.php`

- A vendég megnyithatja a bejegyzések listáját. Látja a bejegyzés címét, a szöveg előnézetét és a szerző nevét.
- Öt mentett bejegyzés esetén az első két oldal együtt pontosan ennek az öt bejegyzésnek az azonosítóit adja vissza, ismétlődés nélkül.
- Tizenöt bejegyzés esetén az első és a második oldalon egyenként 4, a negyediken 3 bejegyzés látható. Mindhárom oldal 200-as választ ad.

**Regisztráció és bejelentkezés** · `AuthFeatureTest.php`

- Érvényes regisztrációkor a rendszer elmenti a felhasználó nevét és e-mail-címét, bejelentkezteti a felhasználót, majd a kezdőlapra irányítja.
- Helyes e-mail-címmel és jelszóval a felhasználó a saját fiókjába jelentkezik be, majd a kezdőlapra kerül.
- Hibás jelszó esetén a rendszer visszairányítja a felhasználót a bejelentkezési oldalra, és az `email` mezőhöz hibaüzenetet rendel. A felhasználó vendég marad.

### Létrehozás, adatellenőrzés, módosítás és törlés (5 eset)

**Létrehozás és adatellenőrzés** · `PostCreatingTest.php` és `tests/Datasets/PostValidation.php`

- A bejelentkezett felhasználó érvényes címmel és szöveggel új bejegyzést hozhat létre. A rendszer elmenti mindkét adatot, majd visszairányítja a felhasználót a listára.
- Hiányzó cím esetén a rendszer visszairányít az űrlapra, és hibát jelez a `title` mezőnél. A `posts` tábla üres marad.
- Hiányzó szöveg esetén a rendszer visszairányít az űrlapra, és hibát jelez a `body` mezőnél. A `posts` tábla üres marad.

**Módosítás és törlés** · `PostUpdatingTest.php` és `PostDeletingTest.php`

- A szerző módosíthatja a saját bejegyzését. Az új cím és szöveg az eredeti azonosítóhoz tartozó sorban jelenik meg, majd a rendszer a bejegyzés részletes oldalára irányítja a szerzőt.
- A szerző törölheti a saját bejegyzését. A sor eltűnik az adatbázisból, és a szerző visszakerül a listára.

### Jogosultságok ellenőrzése (6 eset)

**Vendégek és más bejelentkezett felhasználók** · `PostAuthTest.php`

- Ha a vendég megnyitja az új bejegyzés űrlapját, a rendszer a bejelentkezési oldalra irányítja.
- Ha a vendég érvényes adatokat küld közvetlenül a mentési útvonalra (`POST`), a rendszer 302-es válasszal a bejelentkezési oldalra irányítja. A `posts` tábla üres marad.
- Ha a vendég módosítani próbál egy bejegyzést (`PUT`), 403-as választ kap. A szerző, a cím és a szöveg változatlan marad.
- Ha a vendég törölni próbál egy bejegyzést (`DELETE`), 403-as választ kap. A bejegyzés eredeti adataival együtt megmarad.
- Ha egy bejelentkezett felhasználó más bejegyzését próbálja módosítani, 403-as választ kap. A szerző, a cím és a szöveg változatlan marad.
- Ha egy bejelentkezett felhasználó más bejegyzését próbálja törölni, 403-as választ kap. A bejegyzés az eredeti azonosítójával továbbra is szerepel az adatbázisban.
