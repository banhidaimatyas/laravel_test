# MyBlog

Laravel alkalmazás, amelyben a felhasználók postokat írhatnak. A projekt célja az **1:N (egy-a-többhöz) adatbázis-kapcsolat** bemutatása: egy felhasználónak (`User`) több postja (`Post`) lehet, de minden post pontosan egy felhasználóhoz tartozik.

A 14. lépés egy **N:M (több-a-többhöz) kapcsolatot** is bemutat: a postokhoz bárki írhat kommentet. Egy felhasználó több posthoz is hozzászólhat, és egy posthoz több felhasználó is hozzászólhat. A kapcsolatot a `comments` kapcsolótábla valósítja meg.



## Az adatbázis szerkezete

```mermaid
erDiagram
    users ||--o{ posts : "írja (1:N)"
    users ||--o{ comments : "írja"
    posts ||--o{ comments : "kapja"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at "nullable"
        varchar password
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    posts {
        bigint id PK
        bigint user_id FK "users.id"
        varchar title
        text body
        timestamp created_at
        timestamp updated_at
    }

    comments {
        bigint id PK
        bigint user_id FK "users.id"
        bigint post_id FK "posts.id"
        text body
        timestamp created_at
        timestamp updated_at
    }
```

- **1:N:** egy felhasználónak több postja lehet (`posts.user_id`).
- **N:M:** a `comments` kapcsolótábla köti össze a felhasználókat és a postokat. Egy felhasználó több posthoz, egy posthoz több felhasználó írhat kommentet. Eloquentben: `User::commentedPosts()` és `Post::commenters()` (`belongsToMany`).
- A jelölés: `||` pontosan egy, `o{` nulla vagy több. Minden idegen kulcs `cascadeOnDelete()`, vagyis a felhasználó vagy a post törlésekor a hozzá tartozó sorok is törlődnek.
- A Laravel saját táblái (`sessions`, `cache`, `jobs` stb.) nem szerepelnek az ábrán.

## Lépések

### 1. Környezet

- PHP 8.5
- Laravel (a pontos verziót a `composer show laravel/framework` mutatja)
- Adatbázis: SQLite (`DB_CONNECTION=sqlite` a `.env` fájlban)


### 2. A `posts` tábla migrációjának létrehozása

A migrációs fájlt Artisan paranccsal hoztuk létre:

```sh
php artisan make:migration create_posts_table --create=posts
```

A `--create=posts` kapcsoló miatt a generált fájlban már benne van a `Schema::create('posts', ...)` váz. Ezt egészítettük ki a szükséges oszlopokkal.

Fájl: [database/migrations/2026_11_16_152114_create_posts_table.php](database/migrations/2026_11_16_152114_create_posts_table.php)

```php
public function up(): void
{
    Schema::create('posts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->string('title');
        $table->text('body');
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('posts');
}
```

#### A `posts` tábla oszlopai

| Oszlop       | Típus                  | Leírás                                              |
|--------------|------------------------|-----------------------------------------------------|
| `id`         | unsigned big integer   | Elsődleges kulcs, automatikusan növekszik           |
| `user_id`    | unsigned big integer   | Idegen kulcs, a `users.id` mezőre hivatkozik        |
| `title`      | string (varchar 255)   | A post címe                                         |
| `body`       | text                   | A post szövege (hosszabb tartalomra is alkalmas)    |
| `created_at` | timestamp              | Létrehozás ideje (a Laravel automatikusan kitölti)  |
| `updated_at` | timestamp              | Utolsó módosítás ideje (automatikusan kitöltődik)   |

#### Az idegen kulcs magyarázata

```php
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
```

- `foreignId('user_id')`: `user_id` nevű, előjel nélküli big integer oszlopot hoz létre. A típusa megegyezik a `users.id` típusával.
- `constrained()`: az oszlop nevéből (`user_id`) kikövetkezteti, hogy a `users` tábla `id` mezőjére hivatkozik, és létrehozza az idegen kulcs megszorítást. Így az adatbázis nem enged olyan postot menteni, amelynek a `user_id`-je nem létező felhasználóra mutat.
- `cascadeOnDelete()`: ha egy felhasználót törölnek, az adatbázis automatikusan törli az összes postját is. Így nem maradnak gazdátlan postok.

Ez az oszlop valósítja meg az 1:N kapcsolatot: a „több” oldal (`posts`) tárolja az „egy” oldal (`users`) azonosítóját.

```
users                     posts
-----                     -----
id  <──────────────┐      id
name               └───── user_id
email                     title
...                       body
```

### 3. A migráció futtatása

```sh
php artisan migrate
```

Ellenőrzés:

```sh
php artisan migrate:status
```

Az eredményben a `2026_11_16_152114_create_posts_table` migráció a 2. batchben, `Ran` állapotban szerepel.

Ha vissza kell vonni az utolsó migrációt (ez a `down()` metódust futtatja, vagyis törli a `posts` táblát):

```sh
php artisan migrate:rollback
```

### 4. Kódformázás

A módosított PHP fájlt a Laravel Pint formázóval ellenőriztük:

```sh
vendor/bin/pint database/migrations/2026_11_16_152114_create_posts_table.php
```

### 5. A `Post` modell létrehozása factoryval és seederrel

```sh
php artisan make:model Post --factory --seed
```

A parancs három fájlt hoz létre:

- `app/Models/Post.php`: a modell
- `database/factories/PostFactory.php`: tesztadat-generáló (factory)
- `database/seeders/PostSeeder.php`: adatbázis-feltöltő (seeder)

#### A `Post` modell

Fájl: [app/Models/Post.php](app/Models/Post.php)

```php
#[Fillable(['title', 'body'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

- A `#[Fillable]` attribútum adja meg, mely mezők tölthetők ki tömegesen (`create([...])`, `fill([...])`). Ugyanezt a formát használja a `User` modell is.
- A **`user_id` szándékosan nem fillable.** Ha az lenne, egy űrlapba becsempészett `user_id` mezővel más felhasználó nevében is lehetne postot írni. A `user_id`-t a kapcsolat állítja be (lásd lent).

### 6. Kapcsolatok felvétele a modellekbe

Az 1:N kapcsolatot mindkét modellben definiáljuk, hogy mindkét irányból elérhető legyen.

**Az „egy” oldal: `User` → `hasMany`**

Fájl: [app/Models/User.php](app/Models/User.php)

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function posts(): HasMany
{
    return $this->hasMany(Post::class);
}
```

**A „több” oldal: `Post` → `belongsTo`**

```php
use Illuminate\Database\Eloquent\Relations\BelongsTo;

public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
```

A Laravel a metódusok nevéből és a modellekből kikövetkezteti az idegen kulcsot. A `belongsTo` a `user()` metódusnévből a `user_id` oszlopra, a `hasMany` a `User` modellnévből szintén a `user_id` oszlopra következtet. Mivel a migrációban is így neveztük el, nem kell külön megadni.

#### Használat

```php
// Egy felhasználó összes postja (Collection)
$user->posts;

// Lekérdezésként tovább szűrhető
$user->posts()->latest()->get();

// Egy post szerzője
$post->user->name;

// Új post létrehozása a kapcsolaton keresztül: a user_id automatikusan beállítódik
$user->posts()->create([
    'title' => 'Első post',
    'body' => 'Ez az első postom szövege.',
]);
```

**Tulajdonság vagy metódus?** A `$user->posts` (zárójel nélkül) lefuttatja a lekérdezést, és egy gyűjteményt ad vissza. A `$user->posts()` (zárójellel) egy lekérdezés-építőt ad, amelyhez további feltételek fűzhetők.

### 7. Factory és seeder

**Factory**, fájl: [database/factories/PostFactory.php](database/factories/PostFactory.php)

```php
public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'title' => fake()->sentence(),
        'body' => fake()->paragraphs(3, true),
    ];
}
```

A `'user_id' => User::factory()` azt jelenti, hogy ha nem adunk meg szerzőt, a factory létrehoz hozzá egy új felhasználót. Meglévő felhasználóhoz így lehet postot gyártani:

```php
Post::factory()->for($user)->create();
```

**Seeder**, fájl: [database/seeders/PostSeeder.php](database/seeders/PostSeeder.php)

```php
public function run(): void
{
    User::factory(5)
        ->has(Post::factory()->count(3))
        ->create();
}
```

Ez 5 felhasználót hoz létre, mindegyiket 3 posttal. A `has()` a `posts()` kapcsolaton keresztül köti össze őket.

A [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) eddig egy nem létező `EventSeeder`-t hívott, ami valószínűleg egy korábbi projektből maradt. Ettől a `db:seed` hibára futott volna, ezért a hívást lecseréltük:

```php
$this->call([
    PostSeeder::class,
]);
```

Az adatbázis feltöltése tesztadatokkal:

```sh
php artisan db:seed
```

Vagy az összes tábla újralétrehozása és feltöltése egy lépésben (**minden meglévő adat törlődik!**):

```sh
php artisan migrate:fresh --seed
```

### 8. Az adatbázis feltöltése tesztadatokkal

Futtatás előtt az adatbázis üres volt (0 felhasználó, 0 post).

```sh
php artisan db:seed
```

```
INFO  Seeding database.

Database\Seeders\PostSeeder ...... RUNNING
Database\Seeders\PostSeeder ...... DONE
```

Ellenőrzés tinkerrel:

```sh
php artisan tinker --execute "echo App\Models\User::count().' users, '.App\Models\Post::count().' posts';"
```

Eredmény: **5 felhasználó és 15 post**, minden felhasználónak 3 postja van.

A felhasználónkénti postszám lekérdezése a `withCount()` metódussal:

```php
User::withCount('posts')->get();   // minden userhez egy posts_count mező
```

Egy post a szerzőjével együtt, eager loadinggal:

```php
$post = Post::with('user')->first();
$post->user->name;
```

A `with('user')` egyetlen extra lekérdezéssel tölti be a szerzőket. Nélküle a `$post->user` minden postnál külön lekérdezést indítana (ez az ún. N+1 probléma).

> **Figyelem:** a `db:seed` minden futtatáskor *újabb* 5 felhasználót és 15 postot ad hozzá. Ha tiszta, kezdeti állapotot szeretnél, a `php artisan migrate:fresh --seed` parancsot használd (ez minden meglévő adatot töröl).

### 9. A postok listázása: menüpont, útvonal, controller, nézet

A cél: egy **Postok** menüpont, amely a `/posts` oldalra visz. Ott bárki (bejelentkezés nélkül is) láthatja az összes postot a szerzőjükkel együtt, a legújabbal kezdve.

A kérés útja: **menü link → útvonal (route) → controller → nézet (view)**.

#### Controller

```sh
php artisan make:controller PostController
```

Fájl: [app/Http/Controllers/PostController.php](app/Http/Controllers/PostController.php)

```php
public function index(): View
{
    $posts = Post::with('user')->latest()->paginate(10);

    return view('posts.index', ['posts' => $posts]);

    // Ugyanez rövidebben, a compact() függvénnyel:
    // return view('posts.index', compact('posts'));
}
```

- `with('user')`: eager loading. A szerzőket egyetlen extra lekérdezéssel tölti be, így elkerüljük az N+1 problémát (lásd a 8. lépést).
- `latest()`: rendezés `created_at` szerint csökkenő sorrendben, vagyis a legújabb post kerül előre.
- `paginate(10)`: oldalanként 10 postot ad vissza, és a lapozáshoz szükséges adatokat is tartalmazza.
- `['posts' => $posts]`: a nézetnek átadott adatok. A kulcs (`'posts'`) lesz a változó neve a nézetben (`$posts`).

**Tömb vagy `compact()`?** A `compact('posts')` ugyanazt a `['posts' => $posts]` tömböt állítja elő a változó nevéből, tehát a kettő teljesen egyenértékű. A projektben a tömbös formát használjuk, mert:

- ránézésre látszik, milyen néven mi kerül a nézetbe;
- ha az IDE-vel átnevezzük a változót, a kód nem romlik el (a `compact()`-ban a név csak szöveg, azt az átnevezés nem követi);
- a nézetben más néven is átadhatjuk az adatot, pl. `['items' => $posts]`.

A `compact()` sok változó átadásánál rövidebb. A Laravel dokumentációjában és más projektekben is gyakran előfordul, ezért érdemes felismerni.

#### Útvonal

Fájl: [routes/web.php](routes/web.php)

```php
use App\Http\Controllers\PostController;

Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
```

Az útvonal nincs `auth` middleware mögött, ezért vendégként is elérhető. A `posts.index` név a Laravel elnevezési konvencióját követi (`erőforrás.művelet`), és a későbbi `posts.create`, `posts.store` útvonalak is ehhez fognak illeszkedni.

#### Menüpont

Fájl: [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)

A layoutban két menü van: egy asztali (`md:flex`) és egy mobilos (hamburger ikon). Az új link **mindkettőbe** bekerült, a „Nyitó oldal” után:

```blade
<a href="{{ route('posts.index') }}" class="text-gray-700 hover:text-blue-600">Postok</a>
```

A link a `route()` helperrel, az útvonal nevéből készül. Ha később megváltozik az URL (pl. `/blog`), a menüt nem kell módosítani.

#### Nézet

Fájl: [resources/views/posts/index.blade.php](resources/views/posts/index.blade.php)

```blade
@forelse ($posts as $post)
    <article class="bg-white shadow rounded p-4 mb-4">
        <h2 class="text-lg font-semibold">{{ $post->title }}</h2>
        <p class="text-sm text-gray-500 mb-2">
            {{ $post->user->name }} · {{ $post->created_at->format('Y.m.d. H:i') }}
        </p>
        <p class="text-gray-700">{{ Str::limit($post->body, 200) }}</p>
    </article>
@empty
    <p class="text-gray-600">Még nincs egy post sem.</p>
@endforelse

{{ $posts->links() }}
```

- `@forelse ... @empty`: ugyanaz, mint a `@foreach`, de van egy ága arra az esetre is, ha nincs egyetlen post sem.
- `$post->user->name`: a `belongsTo` kapcsolaton keresztül érjük el a szerző nevét.
- `Str::limit()`: a listában csak a szöveg első 200 karaktere látszik.
- `$posts->links()`: a lapozó linkek. A Laravel alapból Tailwindes lapozót ad, és az `app.css` `@source` sora miatt ennek a stílusai is bekerülnek.

> Az új Tailwind osztályok csak akkor jelennek meg, ha fut a `npm run dev` (vagy le lett futtatva az `npm run build`).

#### Javítás: hivatkozás a nem létező `events.index` útvonalra

Az [AuthController.php](app/Http/Controllers/AuthController.php) sikeres regisztráció és bejelentkezés után a `events.index` útvonalra irányított, ami ebben a projektben nem létezik (valószínűleg egy korábbi projektből maradt). Emiatt a bejelentkezés hibára futott volna. Mindkét helyen átírtuk `posts.index`-re:

```php
return redirect()
    ->intended(route('posts.index'))
    ->with('success', 'Sikeres bejelentkezés!');
```

Ugyanebből az okból a `routes/web.php`-ból kikerült a nem létező `EventController` importja.


### 10. Új post írása bejelentkezett felhasználóknak

A cél: a bejelentkezett felhasználó a postlistán megjelenő **Új post** gombbal egy űrlapra jut, ahol megadhatja a post címét és szövegét. Mentéskor a post az ő nevében jön létre. Vendég nem éri el az űrlapot, és nem is menthet.

Ehhez két útvonal kell:

| Metódus | URL             | Név            | Controller-metódus | Feladata               |
|---------|-----------------|----------------|--------------------|------------------------|
| GET     | `/posts/create` | `posts.create` | `create()`         | Az űrlap megjelenítése |
| POST    | `/posts`        | `posts.store`  | `store()`          | Az új post mentése     |

#### Útvonalak `auth` middleware mögött

Fájl: [routes/web.php](routes/web.php)

```php
Route::middleware('auth')->group(function () {
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
});
```

Az `auth` middleware minden kérésnél ellenőrzi, hogy be van-e jelentkezve a felhasználó. Ha nincs, a `login` nevű útvonalra irányítja át. Bejelentkezés után az `AuthController` `redirect()->intended(...)` hívása visszaviszi oda, ahová eredetileg menni akart (itt a `/posts/create` oldalra).

A védelmet **az útvonalon** kell megoldani: a gomb elrejtése a nézetben önmagában nem lenne védelem, mert az URL-t bárki begépelheti.

#### Validálás: Form Request

```sh
php artisan make:request StorePostRequest
```

Fájl: [app/Http/Requests/StorePostRequest.php](app/Http/Requests/StorePostRequest.php)

```php
public function rules(): array
{
    return [
        'title' => ['required', 'string', 'max:255'],
        'body' => ['required', 'string', 'min:10'],
    ];
}
```

A szerkezet ugyanaz, mint a `RegisterRequest`-ben: a `rules()` a szabályokat, a `messages()` a magyar hibaüzeneteket adja meg. A `max:255` a migrációban megadott `string` oszlop hosszához igazodik.

Ha a validálás nem sikerül, a Laravel a controller futtatása nélkül visszairányít az űrlapra, és a hibaüzeneteket a sessionben adja át (`@error` a nézetben).

#### Controller

Fájl: [app/Http/Controllers/PostController.php](app/Http/Controllers/PostController.php)

```php
public function create(): View
{
    return view('posts.create');
}

public function store(StorePostRequest $request): RedirectResponse
{
    $request->user()->posts()->create($request->validated());

    return redirect()
        ->route('posts.index')
        ->with('success', 'A post sikeresen elkészült!');
}
```

- `StorePostRequest $request`: ha a metódus paramétere egy Form Request, a Laravel a metódus futása **előtt** lefuttatja a validálást.
- `$request->validated()`: **csak** a validált mezőket adja vissza (`title`, `body`). Ha valaki egy `user_id` mezőt csempészne az űrlapba, az ebben nem szerepel.
- `$request->user()->posts()->create(...)`: a bejelentkezett felhasználó `posts()` kapcsolatán keresztül mentünk, így a `user_id` automatikusan az ő azonosítója lesz. Itt használjuk ki az 1:N kapcsolatot.
- `->with('success', ...)`: egyszeri üzenet a sessionben, amelyet a layout zöld dobozban jelenít meg.

A `user_id` védelme így kétszintű: nincs a modell `#[Fillable]` listájában (5. lépés), és a `validated()` sem adja vissza.

#### Nézetek

**Űrlap**, fájl: [resources/views/posts/create.blade.php](resources/views/posts/create.blade.php)

A formázás a regisztrációs űrlapot követi. Fontosabb részek:

```blade
<form action="{{ route('posts.store') }}" method="POST">
    @csrf
    <input type="text" name="title" id="title" value="{{ old('title') }}" ...>
    @error('title')
        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
    @enderror

    <textarea name="body" id="body" rows="8" ...>{{ old('body') }}</textarea>
    ...
</form>
```

- `@csrf`: rejtett token a CSRF-támadás ellen. Nélküle a Laravel 419-es hibával elutasítja a POST kérést.
- `old('title')`: sikertelen validálás után visszatölti, amit a felhasználó beírt, így nem kell újra begépelnie.
- `@error('title')`: ha az adott mezőhöz van hibaüzenet, megjeleníti (a `$message` változóban).
- A `<textarea>` értéke a nyitó és záró tag **között** van, nem `value` attribútumban.

**„Új post” gomb a listában**, fájl: [resources/views/posts/index.blade.php](resources/views/posts/index.blade.php)

```blade
@auth
    <a href="{{ route('posts.create') }}" class="...">Új post</a>
@endauth
```

Az `@auth ... @endauth` közötti rész csak bejelentkezett felhasználónak jelenik meg.

#### Kipróbálás

A seederrel létrehozott felhasználók jelszava a `UserFactory` miatt **`password`**. Bármelyikük e-mail címével be lehet jelentkezni, az e-mail címek pl. így kérdezhetők le:

```sh
php artisan tinker --execute "echo App\Models\User::pluck('email')->implode(PHP_EOL);"
```

> **Windows-on figyelj az idézőjelekre!** A PHP-kódot kívül **dupla** idézőjelbe tedd, belül pedig csak szimpla idézőjelet használj. Kerüld a kódban a `>` jelet (pl. a `fn () =>` formát) és a `$` jelet. Ez a forma PowerShellben, cmd-ben és Git Bash-ben is működik.
>
> A fordított forma (kívül szimpla, belül dupla idézőjel) a cmd-ben elromlik: ott a szimpla idézőjel nem számít idézőjelnek, a kódban lévő `>` jelet pedig a cmd átirányításnak veszi. Ilyenkor a parancs `InvalidArgumentException: Unexpected end of input` hibát ad, és a `>` utáni szövegből egy furcsa nevű fájlt hoz létre, amelybe a hibaüzenet kerül.
>
> Bonyolultabb kódhoz egyszerűbb interaktívan használni: `php artisan tinker`, majd soronként begépelni (kilépés: `exit`).


### 11. Post szerkesztése és törlése (csak a szerzőnek)

A cél: a bejelentkezett felhasználó a **saját** postjainál a listában egy **Szerkesztés** és egy **Törlés** gombot lát. Más postjánál ezek nem jelennek meg, és közvetlen URL-lel vagy kéréssel sem módosíthatja, illetve törölheti azokat.

Itt két különböző dolgot kell ellenőrizni:

| Kérdés                                  | Fogalom                        | Eszköz                    | Ha nem teljesül            |
|-----------------------------------------|--------------------------------|---------------------------|----------------------------|
| Be van-e jelentkezve?                   | hitelesítés (authentication)   | `auth` middleware         | átirányítás a `login`-ra   |
| Az övé-e a post?                        | jogosultság (authorization)    | Policy (`PostPolicy`)     | 403 Forbidden hiba         |

#### Útvonalak

Fájl: [routes/web.php](routes/web.php), az `auth` csoporton belül:

```php
Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
```

| Metódus | URL                  | Név             | Controller-metódus | Feladata                    |
|---------|----------------------|-----------------|--------------------|-----------------------------|
| GET     | `/posts/{post}/edit` | `posts.edit`    | `edit()`           | Szerkesztő űrlap            |
| PUT     | `/posts/{post}`      | `posts.update`  | `update()`         | A módosítás mentése         |
| DELETE  | `/posts/{post}`      | `posts.destroy` | `destroy()`        | A post törlése              |

**Route model binding:** az URL-ben lévő `{post}` paraméter neve megegyezik a controller-metódus `Post $post` paraméterének nevével. Ezért a Laravel az id alapján automatikusan betölti a postot az adatbázisból. Ha nincs ilyen id-jű post, 404-es hibát ad, nekünk nem kell `Post::findOrFail($id)`-t írni.

A nevek és URL-ek a Laravel resource-konvencióját követik (`index`, `create`, `store`, `edit`, `update`, `destroy`).

#### Policy: ki mit tehet a posttal?

```sh
php artisan make:policy PostPolicy --model=Post
```

A generált fájlban sok üres metódus van (`viewAny`, `view`, `create`, `restore`…). Ezekből csak a szükségeseket hagytuk meg.

Fájl: [app/Policies/PostPolicy.php](app/Policies/PostPolicy.php)

```php
class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}
```

A szabály az 1:N kapcsolatra épül: a post akkor a felhasználóé, ha a `user_id` mezője az ő azonosítója.

A Policyt nem kell regisztrálni: a Laravel a névből (`Post` modell → `App\Policies\PostPolicy`) magától megtalálja.

#### Validálás: `UpdatePostRequest`

```sh
php artisan make:request UpdatePostRequest
```

Fájl: [app/Http/Requests/UpdatePostRequest.php](app/Http/Requests/UpdatePostRequest.php)

```php
class UpdatePostRequest extends StorePostRequest {}
```

Szerkesztéskor ugyanazok a szabályok és magyar hibaüzenetek érvényesek, mint új post írásakor, ezért a `StorePostRequest`-ből **örököljük** őket. Így nem kell a szabályokat két helyen karbantartani. Ha később eltérnének, elég ebben az osztályban felülírni a `rules()` metódust.

#### Controller

Fájl: [app/Http/Controllers/PostController.php](app/Http/Controllers/PostController.php)

```php
use Illuminate\Support\Facades\Gate;

public function edit(Post $post): View
{
    Gate::authorize('update', $post);

    return view('posts.edit', ['post' => $post]);
}

public function update(UpdatePostRequest $request, Post $post): RedirectResponse
{
    Gate::authorize('update', $post);

    $post->update($request->validated());

    return redirect()
        ->route('posts.show', $post)   // a 13. lépés óta a post saját oldalára visz
        ->with('success', 'A post sikeresen módosult!');
}

public function destroy(Post $post): RedirectResponse
{
    Gate::authorize('delete', $post);

    $post->delete();

    return redirect()
        ->route('posts.index')
        ->with('success', 'A post törölve.');
}
```

- `Gate::authorize('update', $post)`: meghívja a `PostPolicy::update()` metódust a bejelentkezett felhasználóval és a posttal. Ha `false`-t ad vissza, a Laravel **403 Forbidden** hibával leállítja a kérést, így a következő sorok nem futnak le.
- Az `edit()` metódusban is ellenőrizni kell, nem csak az `update()`-ben. Különben más is megnézhetné a szerkesztő űrlapot.
- `$post->update($request->validated())`: csak a `title` és a `body` módosítható. A `user_id`-t nem lehet átírni, így a postot nem lehet „átadni” más felhasználónak.

#### Szerkesztő űrlap

Fájl: [resources/views/posts/edit.blade.php](resources/views/posts/edit.blade.php)

Felépítése ugyanaz, mint a `create.blade.php`-é, két különbséggel:

```blade
<form action="{{ route('posts.update', $post) }}" method="POST">
    @csrf
    @method('PUT')

    <input type="text" name="title" value="{{ old('title', $post->title) }}" ...>
    <textarea name="body" ...>{{ old('body', $post->body) }}</textarea>
</form>
```

- **`@method('PUT')`**: a HTML űrlap csak `GET` és `POST` kérést tud küldeni. A `@method('PUT')` egy rejtett `_method=PUT` mezőt ad az űrlaphoz, ebből tudja a Laravel, hogy a kérést a `Route::put(...)` útvonalra kell irányítania (ez a *method spoofing*).
- **`old('title', $post->title)`**: a második paraméter az alapértelmezett érték. Első megnyitáskor a post jelenlegi címe jelenik meg, sikertelen validálás után pedig az, amit a felhasználó beírt.
- `route('posts.update', $post)`: a `route()` helper a modellből kiolvassa az id-t, így az URL pl. `/posts/5` lesz.

#### Gombok a listában

Fájl: [resources/views/posts/index.blade.php](resources/views/posts/index.blade.php)

```blade
@can('update', $post)
    <a href="{{ route('posts.edit', $post) }}">Szerkesztés</a>

    <form action="{{ route('posts.destroy', $post) }}" method="POST"
        onsubmit="return confirm('Biztosan törlöd ezt a postot?')">
        @csrf
        @method('DELETE')
        <button type="submit">Törlés</button>
    </form>
@endcan
```

- `@can('update', $post)`: ugyanazt a `PostPolicy::update()` metódust hívja, mint a controller. A gombok tehát pontosan akkor látszanak, amikor a művelet engedélyezett. Vendégnél a `@can` mindig hamis.
- **A törlés űrlap, nem link.** Egy link mindig `GET` kérést küld, és adatot módosító műveletet soha nem végzünk `GET` kéréssel. Az űrlap `@csrf` tokent is küld, és a `@method('DELETE')` miatt a `Route::delete(...)` útvonalra kerül.
- `onsubmit="return confirm(...)"`: törlés előtt a böngésző rákérdez. Ha a felhasználó a „Mégse” gombra kattint, az űrlap nem küldődik el.

> A gombok elrejtése csak kényelmi funkció. A valódi védelem a controllerben lévő `Gate::authorize()`. Ha valaki a gombok nélkül, közvetlen kéréssel próbálja módosítani vagy törölni más postját, 403-as (Forbidden) hibát kap.


### 12. A bejelentkezett felhasználó nevének kiemelése a fejlécben

A fejlécben a felhasználó neve eddig ugyanúgy nézett ki, mint egy menüpont. Most vizuálisan elkülönül tőlük.

Fájl: [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)

**Asztali menü:** a név a sor végén van, előtte függőleges elválasztó vonal és egy felhasználó ikon:

```blade
<span class="flex items-center gap-2 border-l border-gray-300 pl-6 font-semibold text-gray-900">
    <svg class="w-5 h-5 text-blue-600" ... aria-hidden="true">...</svg>
    {{ auth()->user()->name }}
</span>
```

**Mobil menü:** ugyanez, de vízszintes vonallal (`border-t border-gray-300 pt-2`) elválasztva a menüpontoktól.

| Osztály                         | Hatása                                                             |
|---------------------------------|--------------------------------------------------------------------|
| `border-l` / `border-t`         | Bal oldali (függőleges), illetve felső (vízszintes) vonal          |
| `border-gray-300`               | A vonal színe (világosszürke)                                      |
| `pl-6` / `pt-2`                 | Térköz a vonal és a név között                                     |
| `font-semibold text-gray-900`   | Félkövér, sötét szöveg: eltér a szürke menüpontoktól               |
| `flex items-center gap-2`       | Az ikon és a név egy sorban, függőlegesen középre igazítva         |

Az ikon `aria-hidden="true"` attribútumot kapott: tisztán díszítő elem, ezért a képernyőolvasók nem olvassák fel.

### 13. Egy post teljes szövegének megjelenítése

A cél: a listában csak a szöveg eleje látszik. A post címére vagy a **Tovább olvasom →** linkre kattintva egy külön oldal nyílik meg a teljes szöveggel. Ez az oldal bárki számára elérhető. A szerző itt is látja a Szerkesztés és Törlés gombot.

#### Útvonal: a sorrend számít!

Fájl: [routes/web.php](routes/web.php)

```php
Route::middleware('auth')->group(function () {
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    // ...
});

// A /posts/create UTÁN!
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
```

A Laravel az útvonalakat **a megadás sorrendjében** vizsgálja, és az első illeszkedőt választja. A `/posts/{post}` minta a `/posts/create` címre is illeszkedik: ilyenkor a `{post}` értéke a `"create"` szöveg lenne. Ha a `show` útvonal állna elöl, a `/posts/create` cím nem az űrlapot nyitná meg, hanem egy `create` id-jű postot keresne, és 404-es hibát adna. Ezért a `show` útvonal a fájlban a `create` után áll.

Az útvonal nincs az `auth` csoportban, így vendég is elérheti.

#### Controller

Fájl: [app/Http/Controllers/PostController.php](app/Http/Controllers/PostController.php)

```php
public function show(Post $post): View
{
    return view('posts.show', ['post' => $post]);
}
```

A postot a route model binding tölti be. Nem létező id esetén a Laravel 404-es hibát ad.

**Változás az `update()` metódusban:** szerkesztés után eddig a listára irányított, most a post saját oldalára (`route('posts.show', $post)`), ahol rögtön látszik a módosított szöveg.

#### Nézet

Fájl: [resources/views/posts/show.blade.php](resources/views/posts/show.blade.php)

```blade
<h1 class="text-2xl font-bold mb-1">{{ $post->title }}</h1>
<p class="text-sm text-gray-500 mb-4">
    {{ $post->user->name }} · {{ $post->created_at->format('Y.m.d. H:i') }}
    @if ($post->updated_at->gt($post->created_at))
        · módosítva: {{ $post->updated_at->format('Y.m.d. H:i') }}
    @endif
</p>

<div class="text-gray-700 whitespace-pre-line">{{ $post->body }}</div>

@include('posts.partials.actions', ['post' => $post])
```

- `$post->updated_at->gt($post->created_at)`: a dátumok Carbon objektumok. A `gt()` (*greater than*) igaz, ha a post a létrehozása után módosult, ilyenkor ezt is kiírjuk.
- **`whitespace-pre-line`**: a HTML alapból egy szóközzé vonja össze a sortöréseket, így a több bekezdésből álló szöveg egyetlen tömbként jelenne meg. Ezzel a Tailwind osztállyal a sortörések megmaradnak.
- A `{{ }}` itt is **escape-eli** a szöveget: ha valaki HTML-t vagy `<script>` taget ír a postba, az szövegként jelenik meg, és nem fut le (XSS elleni védelem). Ezért **nem** használunk `{!! !!}`-t, és nem alakítjuk a sortöréseket `<br>`-ré.

#### Közös gombok: `@include` és partial nézet

A Szerkesztés és Törlés gomb a listában és a post oldalán is kell. Ahelyett, hogy kétszer leírnánk, egy külön fájlba (*partial*) kerültek:

Fájl: [resources/views/posts/partials/actions.blade.php](resources/views/posts/partials/actions.blade.php)

```blade
@can('update', $post)
    <div class="flex gap-4 mt-3 text-sm">
        <a href="{{ route('posts.edit', $post) }}" ...>Szerkesztés</a>
        <form action="{{ route('posts.destroy', $post) }}" method="POST" ...>
            @csrf
            @method('DELETE')
            <button type="submit" ...>Törlés</button>
        </form>
    </div>
@endcan
```

Beillesztése a `index.blade.php` és a `show.blade.php` fájlba:

```blade
@include('posts.partials.actions', ['post' => $post])
```

A második paraméterben adjuk át a partialnak a szükséges változókat. Ha később változik a gombok kinézete, elég egy helyen módosítani.

#### Linkek a listában

Fájl: [resources/views/posts/index.blade.php](resources/views/posts/index.blade.php)

```blade
<h2 class="text-lg font-semibold">
    <a href="{{ route('posts.show', $post) }}" class="hover:text-blue-600">{{ $post->title }}</a>
</h2>
...
<a href="{{ route('posts.show', $post) }}" class="...">Tovább olvasom &rarr;</a>
```




### 14. Kommentek: N:M kapcsolat a felhasználók és a postok között

A cél: bármelyik bejelentkezett felhasználó írhat kommentet bármelyik posthoz. A kommentjét mindenki törölheti, a post szerzője pedig a saját postja alatt **bármelyik** kommentet törölheti.

#### Miért N:M?

- Egy felhasználó **több** posthoz is írhat kommentet.
- Egy posthoz **több** felhasználó is írhat kommentet.

Ezt nem lehet egyetlen idegen kulccsal megoldani (sem a `users`, sem a `posts` táblába nem tehetünk egy darab `post_id`, ill. `user_id` oszlopot). Ehhez egy harmadik, ún. **kapcsolótábla** (pivot tábla) kell, amely mindkét táblára hivatkozik. Ez a `comments` tábla:

```
users                comments              posts
-----                --------              -----
id  <──────────┐     id               ┌──> id
name           └──── user_id          │    user_id
email                post_id ─────────┘    title
...                  body                  body
                     created_at            ...
                     updated_at
```

A kapcsolótábla minden sora egy (felhasználó, post) párt köt össze, és egy plusz adatot is tárol: a komment szövegét (`body`).

**Eltérés a „tankönyvi” pivot táblától.** Egy szokásos kapcsolótáblában (pl. `post_tag`) nincs saját `id`, és egy pár csak egyszer szerepelhet. Itt viszont:

- ugyanaz a felhasználó ugyanahhoz a posthoz **több** kommentet is írhat, ezért nincs egyedi `(user_id, post_id)` megszorítás;
- egy-egy kommentet külön kell tudni törölni, ezért van **saját `id`-ja**.

#### Modell, migráció, factory, seeder, policy egy paranccsal

```sh
php artisan make:model Comment --pivot --migration --factory --seed --policy
```

A `--pivot` kapcsoló miatt a `Comment` osztály nem a `Model`, hanem a `Pivot` osztályból származik. A generált migráció neve `create_comment_table` lett (egyes számban), ezt átneveztük `create_comments_table`-re.

#### Migráció

Fájl: [database/migrations/2026_11_29_134159_create_comments_table.php](database/migrations/2026_11_29_134159_create_comments_table.php)

```php
Schema::create('comments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('post_id')->constrained()->cascadeOnDelete();
    $table->text('body');
    $table->timestamps();
});
```

A `cascadeOnDelete()` mindkét idegen kulcson: ha törlünk egy felhasználót **vagy** egy postot, a hozzá tartozó kommentek is törlődnek.

```sh
php artisan migrate
```

#### A `Comment` modell

Fájl: [app/Models/Comment.php](app/Models/Comment.php)

```php
#[Fillable(['body'])]
class Comment extends Pivot
{
    use HasFactory;

    protected $table = 'comments';

    public $incrementing = true;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
```

- `protected $table = 'comments'`: a `Pivot` modell alapból egyes számú táblanevet (`comment`) találna ki, ezért meg kell adni.
- `public $incrementing = true`: a pivot modelleknek alapból nincs automatikusan növekvő azonosítójuk, ennek a táblának viszont van.
- Mint a `Post`-nál, itt sem fillable a `user_id` és a `post_id`, így űrlapból nem lehet más nevében kommentelni.

#### Kapcsolatok

Az N:M kapcsolatot mindkét oldalon `belongsToMany` írja le.

Fájl: [app/Models/User.php](app/Models/User.php)

```php
// Azok a postok, amelyekhez a felhasználó kommentet írt
public function commentedPosts(): BelongsToMany
{
    return $this->belongsToMany(Post::class, 'comments')
        ->using(Comment::class)
        ->withPivot('id', 'body')
        ->withTimestamps();
}

// A felhasználó kommentjei
public function comments(): HasMany
{
    return $this->hasMany(Comment::class);
}
```

Fájl: [app/Models/Post.php](app/Models/Post.php)

```php
// Azok a felhasználók, akik kommentet írtak a posthoz
public function commenters(): BelongsToMany
{
    return $this->belongsToMany(User::class, 'comments')
        ->using(Comment::class)
        ->withPivot('id', 'body')
        ->withTimestamps();
}

// A post kommentjei
public function comments(): HasMany
{
    return $this->hasMany(Comment::class)->chaperone();
}
```

| Rész                         | Jelentése                                                                                          |
|------------------------------|----------------------------------------------------------------------------------------------------|
| `belongsToMany(Post::class, 'comments')` | N:M kapcsolat. A kapcsolótábla nevét meg kell adni, mert a Laravel alapból `post_user`-t keresne. |
| `->using(Comment::class)`    | A kapcsolótábla sorai `Comment` objektumként érhetők el (`$post->pivot`)                           |
| `->withPivot('id', 'body')`  | A két idegen kulcson kívül ezeket az oszlopokat is betölti a kapcsolótáblából                      |
| `->withTimestamps()`         | Az `attach()` kitölti a `created_at` és `updated_at` mezőket                                       |
| `->chaperone()`              | A betöltött kommentekbe visszaállítja a `post` kapcsolatot, így a `$comment->post` nem indít újabb lekérdezést |

**Miért van `hasMany` is?** A `belongsToMany` a *másik oldal* modelljeit adja vissza (postokat, ill. felhasználókat), a komment csak a `pivot`-on keresztül érhető el. A post oldalán viszont a kommenteket szeretnénk listázni, ezért kényelmesebb a `comments()` kapcsolat is. Így a `Comment` modell egyszerre kapcsolótábla és önálló modell.

#### Használat

```php
// Új komment az N:M kapcsolaton keresztül: új sort szúr be a comments táblába.
// A user_id és a post_id automatikusan kitöltődik, a többi oszlop a második paraméter.
$user->commentedPosts()->attach($post, ['body' => 'Nagyon jó post!']);

// Ugyanez a másik irányból
$post->commenters()->attach($user, ['body' => 'Nagyon jó post!']);

// Azok a postok, amelyekhez a felhasználó hozzászólt
$user->commentedPosts;

// Egy kommentelő és a kommentje (a pivot egy Comment objektum)
foreach ($post->commenters as $commenter) {
    echo $commenter->name.': '.$commenter->pivot->body;
}

// A post kommentjei az írójukkal együtt
$post->comments()->with('user')->get();
```

> **Figyelem:** a `detach()` a pár **összes** sorát törli! A `$user->commentedPosts()->detach($post)` a felhasználó minden kommentjét törölné az adott postnál. Egyetlen kommentet ezért az azonosítója alapján törlünk: `$comment->delete()`.

Ha ugyanaz a felhasználó többször hozzászól egy posthoz, a `$post->commenters` gyűjteményben is többször szerepel (minden kommentjével egyszer). Ha csak a különböző kommentelőkre vagyunk kíváncsiak: `$post->commenters->unique('id')`.

#### Factory és seeder

Fájl: [database/factories/CommentFactory.php](database/factories/CommentFactory.php)

```php
return [
    'user_id' => User::factory(),
    'post_id' => Post::factory(),
    'body' => fake()->sentences(2, true),
];
```

Meglévő felhasználóhoz és posthoz: `Comment::factory()->for($user)->for($post)->create();`

Fájl: [database/seeders/CommentSeeder.php](database/seeders/CommentSeeder.php)

```php
$users = User::all();

Post::all()->each(function (Post $post) use ($users): void {
    $commentCount = fake()->numberBetween(0, 4);

    for ($i = 0; $i < $commentCount; $i++) {
        $post->commenters()->attach($users->random(), [
            'body' => fake()->sentences(2, true),
        ]);
    }
});
```

Minden post 0–4 kommentet kap, véletlenszerűen választott meglévő felhasználóktól. A seeder a [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)-ban a `PostSeeder` **után** fut, mert már létező felhasználókra és postokra van szüksége:

```php
$this->call([
    PostSeeder::class,
    CommentSeeder::class,
]);
```

Csak a kommentek hozzáadása a meglévő adatokhoz:

```sh
php artisan db:seed --class=CommentSeeder
```

#### Policy: ki törölheti a kommentet?

Fájl: [app/Policies/CommentPolicy.php](app/Policies/CommentPolicy.php)

```php
public function delete(User $user, Comment $comment): bool
{
    return $user->id === $comment->user_id
        || $user->id === $comment->post->user_id;
}
```

Törölni a komment írója **vagy** annak a postnak a szerzője tud, amelyhez a komment tartozik. A második feltétel a komment → post → szerző kapcsolatláncon keresztül ellenőrzi a tulajdonost.

Kommentet írni bárki tud, aki be van jelentkezve, ehhez nem kell Policy, elég az `auth` middleware.

#### Validálás: `StoreCommentRequest`

```sh
php artisan make:request StoreCommentRequest
```

Fájl: [app/Http/Requests/StoreCommentRequest.php](app/Http/Requests/StoreCommentRequest.php)

```php
public function rules(): array
{
    return [
        'body' => ['required', 'string', 'max:1000'],
    ];
}
```

A `user_id`-t és a `post_id`-t nem az űrlapból vesszük: a szerzőt a bejelentkezett felhasználó, a postot az URL adja.

#### Útvonalak

Fájl: [routes/web.php](routes/web.php), az `auth` csoporton belül:

```php
Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->name('comments.store');
Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
```

| Metódus | URL                       | Név                | Controller-metódus | Feladata                    |
|---------|---------------------------|--------------------|--------------------|-----------------------------|
| POST    | `/posts/{post}/comments`  | `comments.store`   | `store()`          | Új komment egy posthoz      |
| DELETE  | `/comments/{comment}`     | `comments.destroy` | `destroy()`        | Egy komment törlése         |

A mentés URL-je tartalmazza a postot (melyik posthoz írunk), a törlésé csak a kommentet, mert annak saját azonosítója van.

#### Controller

```sh
php artisan make:controller CommentController
```

Fájl: [app/Http/Controllers/CommentController.php](app/Http/Controllers/CommentController.php)

```php
public function store(StoreCommentRequest $request, Post $post): RedirectResponse
{
    $request->user()->commentedPosts()->attach($post, $request->validated());

    return redirect()
        ->route('posts.show', $post)
        ->with('success', 'A komment elküldve!');
}

public function destroy(Comment $comment): RedirectResponse
{
    Gate::authorize('delete', $comment);

    $comment->delete();

    return redirect()
        ->route('posts.show', $comment->post_id)
        ->with('success', 'A komment törölve.');
}
```

- `store()`: az `attach()` az N:M kapcsolaton keresztül menti a kommentet.
- `destroy()`: a `Gate::authorize()` a `CommentPolicy` alapján 403-as hibát ad, ha a felhasználó nem törölheti. A törlés `delete()`-tel, és nem `detach()`-csal történik (lásd fent).

A `PostController` is módosult:

Fájl: [app/Http/Controllers/PostController.php](app/Http/Controllers/PostController.php)

```php
// index(): minden posthoz egy comments_count mezőt is lekérdez
$posts = Post::with('user')->withCount('comments')->latest()->paginate(10);

// show(): a kommenteket az írójukkal együtt, a legrégebbivel kezdve töltjük be
$post->load([
    'user',
    'comments' => fn ($query) => $query->with('user')->oldest(),
]);
```

A `comments.user` eager loadinggal és a `chaperone()`-nal elkerüljük az N+1 problémát: a kommentek számától függetlenül ugyanannyi lekérdezés fut.

#### Nézetek

A kommentek egy új partial nézetbe kerültek.

Fájl: [resources/views/posts/partials/comments.blade.php](resources/views/posts/partials/comments.blade.php)

```blade
@forelse ($post->comments as $comment)
    <div class="bg-white shadow rounded p-4 mb-3">
        <p class="text-sm text-gray-500 mb-1">
            {{ $comment->user->name }} · {{ $comment->created_at->format('Y.m.d. H:i') }}
        </p>
        <p class="text-gray-700 whitespace-pre-line">{{ $comment->body }}</p>

        @can('delete', $comment)
            <form action="{{ route('comments.destroy', $comment) }}" method="POST" ...>
                @csrf
                @method('DELETE')
                <button type="submit" ...>Törlés</button>
            </form>
        @endcan
    </div>
@empty
    <p class="text-gray-600 mb-3">Még nincs egy komment sem.</p>
@endforelse

@auth
    <form action="{{ route('comments.store', $post) }}" method="POST" ...>
        @csrf
        <textarea name="body" ...>{{ old('body') }}</textarea>
        ...
    </form>
@else
    <p>Kommenteléshez <a href="{{ route('login') }}">jelentkezz be</a>.</p>
@endauth
```

- `@can('delete', $comment)`: a Törlés gombot csak a komment írója és a post szerzője látja.
- `@auth ... @else`: az űrlap csak bejelentkezve jelenik meg, vendégnek egy bejelentkezési link.

Beillesztése a [show.blade.php](resources/views/posts/show.blade.php) végére, az `<article>` után:

```blade
@include('posts.partials.comments', ['post' => $post])
```

A listában ([index.blade.php](resources/views/posts/index.blade.php)) minden postnál látszik a kommentek száma:

```blade
{{ $post->user->name }} · {{ $post->created_at->format('Y.m.d. H:i') }}
· {{ $post->comments_count }} komment
```
