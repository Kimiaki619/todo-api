# Todo API デモ

## 目的

クリーンアーキテクチャの理解とdockerの理解を深めるためのデモプロジェクト。

- Entity・UseCase・Repository・Controllerの役割分担を体感する
- DBなし（InMemoryRepository）でビジネスロジックが動くことを確認する
- DIコンテナ（bind）でRepositoryを差し替える仕組みを体感する
- Docker上でLaravelを動かす構成を学ぶ

## 技術スタック

- PHP / Laravel
- Docker
- クリーンアーキテクチャ

## 実装順序
### 開発環境作成手順
```
① Docker環境を作る
② Laravelプロジェクト作成
③ ファイル構成を整える（クリーンアーキテクチャ用）                                                      
④ 実装（Entity → UseCase → Repository → Controller）
```

### 開発手順(クリーンアーキテクチャ✖️laravel)
```
① Todo Entity                  ビジネスルールの定義
② TodoRepositoryInterface      抽象（何ができるかだけ）
③ Use Cases                    処理フロー（作成・取得・更新・削除）
④ InMemoryTodoRepository       DBなしで動く偽実装
⑤ TodoController               HTTPリクエストをUseCaseに渡す
⑥ DI登録                       InterfaceとRepositoryを紐づける
```

## エンドポイント

| メソッド | パス | 説明 |
|--------|------|------|
| GET | /api/todos | 一覧取得 |
| POST | /api/todos | 作成 |
| PUT | /api/todos/{id} | 更新 |
| DELETE | /api/todos/{id} | 削除 |

## 1.Docke環境構築
```
 todo-api/                   
  ├── README.md                                                                                           
  └── docker/                                                                                             
      ├── Dockerfile          ← PHP8.2 + Composer                                                         
      └── docker-compose.yml  ← ポート8000でLaravelを動かす                                               
```                                                                                                       
  docker-composeのpoint：
  - tty: true → Laravelのサーバーを起動したままにするため常駐させる                                       
  - ports: 8000:8000 → ブラウザでAPIにアクセスするため必要 
  - todo-apiをappにマウントしている

## 2.Laravelプロジェクト作成
### dockerコマンド
使用したコマンド
- ビルド
  - docker compose -f docker/docker-compose.yml build
- laravelダウンロード（composerを使用して、pythonでいうpip）
  - docker compose -f docker/docker-compose.yml run --rm app composer create-project laravel/laravel src
- サーバーを立ち上げる(コマンドを実行するから)
  - docker compose -f docker/docker-compose.yml up 

## 3.ファイル構成を整える（クリーンアーキテクチャ用）

```
src/app/
├── Domain/
│   ├── Entities/               ← Todo Entity（ビジネスルール）
│   └── Repositories/           ← TodoRepositoryInterface（抽象）
├── Application/
│   └── UseCases/               ← CreateTodo, GetTodos, UpdateTodo, DeleteTodo
└── Adapters/
    ├── Http/
    │   └── Controllers/        ← TodoController（HTTPを受け取る）
    └── Persistence/
        └── Repositories/       ← InMemoryTodoRepository（DBなし偽実装）
```

### なぜこの構成にするのか

**Domain/ を分ける理由**
- ビジネスルール（「タイトルは必須」など）を Laravel に依存させないため
- DB もフレームワークも関係なく、純粋な PHP クラスとして定義できる
- ここを変えることはほぼない（最も安定した層）

**Application/ を分ける理由**
- 「Todoを作成する」「一覧を取得する」という処理フローをまとめる場所
- HTTP のことも DB のことも知らない。Use Case だけに集中できる
- Controller が変わっても、CLI から呼ばれても、同じ Use Case を使い回せる

**Adapters/ を分ける理由**
- 外の世界（HTTP, DB）と内側（Domain, UseCase）をつなぐ変換役
- `Http/Controllers/` → HTTP リクエストを受け取り UseCase に渡す
- `Persistence/Repositories/` → UseCase からの指示を DB（や InMemory）に伝える
- ここを差し替えるだけで DB を変えられる（InMemory → MySQL など）

**Laravelデフォルトの `Http/Controllers/` を使わない理由**
- デフォルトのまま使うと Laravel に依存したコードが混ざりやすい
- `Adapters/Http/Controllers/` に置くことで「これは外側の層だ」と明示できる

## 4.実装

### ① Todo Entity
**ファイル:** `app/Domain/Entities/Todo.php`

```php
class Todo
{
    private string $id;
    private string $title;
    private bool $completed;

    public function __construct(string $id, string $title, bool $completed = false)
    {
        if (empty($title)) {
            throw new \InvalidArgumentException('タイトルは必須です');
        }
        $this->id        = $id;
        $this->title     = $title;
        $this->completed = $completed;
    }

    public function getId(): string     { return $this->id; }
    public function getTitle(): string  { return $this->title; }
    public function isCompleted(): bool { return $this->completed; }

    public function complete(): void
    {
        $this->completed = true;
    }

    public function updateTitle(string $title): void
    {
        if (empty($title)) {
            throw new \InvalidArgumentException('タイトルは必須です');
        }
        $this->title = $title;
    }
}
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| `Laravel` を use していない | Entity は最内層。フレームワークに依存すると、Laravel を変えたときにビジネスルールも修正が必要になる |
| プロパティを `private` にした | 外から直接書き換えられないようにする。変更はメソッド経由のみ |
| コンストラクタでバリデーション | 「タイトルが空のTodoは存在できない」というビジネスルールをここで守る。Controller や UseCase に書くと漏れが起きやすい |
| `complete()` メソッドを用意した | `$todo->completed = true` と直接書けてしまうと、将来「完了時にログを残す」などの処理を追加しにくい。メソッドを経由することで変更を1箇所に閉じ込められる |
| `updateTitle()` を別メソッドにした | タイトル変更時のバリデーションをここに集約するため。UseCase 側でバリデーションを書くと重複・漏れが起きる |
| `completed = false` をデフォルトにした | Todo を作った時点では未完了が自然な初期状態。毎回 `false` を渡す必要がなくなる |

### ② TodoRepositoryInterface
**ファイル:** `app/Domain/Repositories/TodoRepositoryInterface.php`

```php
interface TodoRepositoryInterface
{
    public function findAll(): array;
    public function findById(string $id): ?Todo;
    public function save(Todo $todo): void;
    public function delete(string $id): void;
}
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| `interface` にした | 「何ができるか」だけを宣言する。中身（DBへの接続方法など）はここに書かない |
| `Domain/Repositories/` に置いた | UseCase はこの Interface に依存する。Interface が Domain 層にあることで、UseCase は DB のことを知らずに済む |
| DB のコードを一切書かない | ここに Eloquent などを書くと、UseCase が Laravel に依存してしまう |
| `?Todo` の `?` はなぜか | `findById` で存在しない ID を渡したとき `null` を返せるようにする。`?` は「Todoまたはnull」の意味 |
| `save()` を作成・更新で共用にした | 新規作成も更新も「保存する」という操作は同じ。メソッドを分けると UseCase 側で呼び分けが必要になり複雑になる |

**UseCase との関係**

UseCase はこの Interface だけを知っている。実際に InMemory なのか DB なのかは関知しない。

```
UseCase → TodoRepositoryInterface（抽象）← InMemoryTodoRepository（④で作る実装）
```

DI 登録（⑥）で「Interface が来たら InMemory を渡す」と紐づけることで差し替えが効く。

### ③ Use Cases
**ファイル:** `app/Application/UseCases/` 配下に4ファイル

#### CreateTodoUseCase
```php
public function execute(string $title): Todo
{
    $todo = new Todo(Uuid::uuid4()->toString(), $title);
    $this->repository->save($todo);
    return $todo;
}
```

#### GetTodosUseCase
```php
public function execute(): array
{
    return $this->repository->findAll();
}
```

#### UpdateTodoUseCase
```php
public function execute(string $id, ?string $title, ?bool $completed): Todo
{
    $todo = $this->repository->findById($id);
    if ($todo === null) throw new \RuntimeException('Todoが見つかりません');

    if ($title !== null)    $todo->updateTitle($title);
    if ($completed === true) $todo->complete();

    $this->repository->save($todo);
    return $todo;
}
```

#### DeleteTodoUseCase
```php
public function execute(string $id): void
{
    if ($this->repository->findById($id) === null) {
        throw new \RuntimeException('Todoが見つかりません');
    }
    $this->repository->delete($id);
}
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| コンストラクタで `TodoRepositoryInterface` を受け取る | 実装（InMemory か DB か）を UseCase が知らなくていい。DI コンテナが自動で渡してくれる |
| `Uuid::uuid4()` で ID を生成する | ID 採番はビジネス的な決定なので UseCase が担う。DB の AUTO_INCREMENT に依存しない |
| `title` と `completed` を `?` で受け取る（UpdateTodo） | どちらか一方だけ更新できるようにするため。`null` が来たら「変更なし」とみなす |
| 更新前に `findById` で存在確認する | 存在しない Todo を更新・削除しようとしたときに早めにエラーを返す |
| `complete()` と `updateTitle()` を Entity のメソッドで呼ぶ | ビジネスルール（バリデーションなど）は Entity に閉じ込めてある。UseCase は「何をするか」だけ決める |
| HTTP や DB のコードを書かない | UseCase は処理フローだけ。外の世界（HTTP・DB）を知ると層の境界が崩れる |

### ④ Repository 実装
**ファイル:** `app/Adapters/Persistence/Repositories/` 配下に2ファイル

今回は `FakeTodoRepository` だけを使う。`EloquentTodoRepository` は将来 DB を繋げるときの置き場として用意だけしておく。

#### FakeTodoRepository（今回使う）
```php
class FakeTodoRepository implements TodoRepositoryInterface
{
    private array $todos = [];

    public function findAll(): array  { return array_values($this->todos); }
    public function findById(string $id): ?Todo { return $this->todos[$id] ?? null; }
    public function save(Todo $todo): void      { $this->todos[$todo->getId()] = $todo; }
    public function delete(string $id): void    { unset($this->todos[$id]); }
}
```

#### EloquentTodoRepository（未使用・将来用）
```php
class EloquentTodoRepository implements TodoRepositoryInterface
{
    // DBを繋げるタイミングで実装する
    // AppServiceProvider の bind を差し替えるだけで切り替えられる
}
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| `InMemory` でなく `Fake` という名前にした | 「本物ではない偽実装」という意図が伝わりやすい。テストでもよく使われる命名 |
| `private array $todos = []` で保持する | DB の代わりにメモリ上の配列に保存する。サーバーを再起動すると消えるが、開発初期は十分 |
| `$todos[$id]` をキーに使う | ID で直接アクセスできるので `findById` が速い。配列のキーを ID にするのは Fake 実装の定番 |
| `array_values()` を使う（findAll） | キーが飛び飛びになっても 0始まりの配列として返せる。JSON にしたとき `{}` でなく `[]` になる |
| `EloquentTodoRepository` も作った | UseCase や Controller は Interface にしか依存していないので、bind を1行変えるだけで Fake → DB に切り替えられることを示すため |
| `EloquentTodoRepository` に `throw new \LogicException` を書いた | 誤って呼ばれたときに気づけるようにする。空実装だとバグが静かに通ってしまう |

### ⑤ TodoController
**ファイル:** `app/Adapters/Http/Controllers/TodoController.php`

```php
class TodoController
{
    public function __construct(
        private GetTodosUseCase $getTodosUseCase,
        private CreateTodoUseCase $createTodoUseCase,
        private UpdateTodoUseCase $updateTodoUseCase,
        private DeleteTodoUseCase $deleteTodoUseCase,
    ) {}

    public function index(): JsonResponse     // GET  /api/todos
    public function store(Request $request)   // POST /api/todos
    public function update(Request $request, string $id)  // PUT /api/todos/{id}
    public function destroy(string $id)       // DELETE /api/todos/{id}
}
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| `Adapters/Http/Controllers/` に置いた | デフォルトの `Http/Controllers/` でなくAdapters層に置くことで「外と内をつなぐ役割」と明示できる |
| UseCase をコンストラクタで受け取る | Controller は UseCase を呼ぶだけ。DB や Entity の中身を知らなくていい |
| `$request->validate()` を Controller に書いた | HTTPリクエストの検証は「外側の世界の仕事」。UseCase や Entity に書くと層の境界が崩れる |
| Entity をそのまま返さず配列に変換した | Entity は内側の層のオブジェクト。JSON に変換する（外側の形に直す）のは Adapter 層の仕事 |
| `sometimes` バリデーションを使った（update） | タイトルだけ・完了フラグだけの部分更新を許可するため。`required` だと両方必須になってしまう |
| 204 を返した（destroy） | 削除成功はレスポンスボディが不要。HTTP の慣習として「中身なし成功」は 204 を使う |

**切り替え方（将来 DB に繋ぐとき）**

AppServiceProvider の bind を1行変えるだけでよい。UseCase も Controller も変更不要。

```php
// 今は Fake
$this->app->singleton(TodoRepositoryInterface::class, FakeTodoRepository::class);

// DBに切り替えるときはここだけ変える
$this->app->singleton(TodoRepositoryInterface::class, EloquentTodoRepository::class);
```

### ⑥ DI登録 ＋ ルーティング

#### DI登録
**ファイル:** `app/Providers/AppServiceProvider.php`

```php
use App\Adapters\Persistence\Repositories\FakeTodoRepository;
use App\Domain\Repositories\TodoRepositoryInterface;

public function register(): void
{
    $this->app->singleton(TodoRepositoryInterface::class, FakeTodoRepository::class);
}
```

#### ルーティング
**ファイル:** `routes/api.php`（新規作成）、`bootstrap/app.php`（api行を追加）

```php
// routes/api.php
Route::apiResource('todos', TodoController::class);
```

```php
// bootstrap/app.php
->withRouting(
    api: __DIR__.'/../routes/api.php',  // ← 追加
    web: __DIR__.'/../routes/web.php',
    ...
)
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| `bind` でなく `singleton` にした | `bind` はリクエストのたびに新しいインスタンスを作る。`singleton` は1回だけ作って使い回す。FakeRepository は配列でデータを持つので、リクエストをまたいでデータが消えないようにするため `singleton` が必要 |
| Interface をキーにして登録した | UseCase のコンストラクタは `TodoRepositoryInterface` を型として受け取る。Laravel はその型を見て、ここで登録した実装を自動で渡してくれる |
| `api.php` を新規作成した | Laravel 11 はデフォルトで `api.php` が存在しない。`bootstrap/app.php` に `api:` を追加することで有効になる |
| `Route::apiResource` 1行にした | index/store/update/destroy の4つのルートをまとめて登録できる Laravel の機能。個別に `Route::get/post/put/delete` を書く必要がない |

**DI の流れ（まとめ）**

```
リクエスト
    ↓
TodoController（UseCaseを受け取る）
    ↓
CreateTodoUseCase など（TodoRepositoryInterfaceを受け取る）
    ↓
Laravel DIコンテナ が AppServiceProvider の登録を見て
    ↓
FakeTodoRepository を自動で渡してくれる
```

**Provider を増やすタイミング**

| 規模 | 方針 |
|------|------|
| デモ・小規模 | AppServiceProvider に追記するだけでOK |
| 本番・中〜大規模 | 機能ごとに Provider を分ける |

機能が増えて AppServiceProvider が長くなってきたら、以下のように分割する。

```
app/Providers/
├── AppServiceProvider.php   ← 共通設定
├── TodoServiceProvider.php  ← Todo関連のDI
└── UserServiceProvider.php  ← User関連のDI
```

新しい Provider を作ったら `bootstrap/app.php` に登録する。

```php
->withProviders([
    App\Providers\TodoServiceProvider::class,
])
```

今回はデモなので AppServiceProvider への追記だけで十分。

## 5.テスト

### テストの種類と場所

```
tests/
├── Unit/                         ← 単体テスト（LaravelもDBも不要）
│   ├── TodoTest.php              ← Entity のビジネスルール
│   ├── CreateTodoUseCaseTest.php ← 作成UseCase
│   ├── UpdateTodoUseCaseTest.php ← 更新UseCase
│   └── DeleteTodoUseCaseTest.php ← 削除UseCase
└── Feature/
    └── TodoApiTest.php           ← 全体テスト（HTTPリクエスト〜レスポンスまで）
```

### 実行コマンド

```bash
# 全テスト実行（todo-api/ から実行する）
docker compose -f docker/docker-compose.yml run --rm -w /app/src app php artisan test

# 単体テストだけ実行
docker compose -f docker/docker-compose.yml run --rm -w /app/src app php artisan test --testsuite=Unit

# 全体テストだけ実行
docker compose -f docker/docker-compose.yml run --rm -w /app/src app php artisan test --testsuite=Feature
```

`-w /app/src` はコンテナ内の作業ディレクトリを Laravel プロジェクトのルートに指定するオプション。これがないと `artisan` が `vendor/` を見つけられない。

### なぜこう書いたのか

| 実装 | 理由 |
|------|------|
| Unit テストは `PHPUnit\Framework\TestCase` を継承した | Laravel を起動しないので高速。DB も HTTP も不要で Entity・UseCase だけを検証できる |
| Unit テストで `FakeTodoRepository` を直接 `new` した | DI コンテナを使わずに依存を手動で渡す。何を渡しているか明示的でテストが読みやすい |
| Feature テストは `Tests\TestCase`（Laravel の TestCase）を継承した | `getJson/postJson` などの HTTP テストヘルパーが使えるようになる |
| Feature テストで DB 設定を書いていない | `singleton` で登録した `FakeTodoRepository` がそのまま使われるので DB 不要 |
| `setUp()` でテストデータを事前に作った（UpdateTodo・DeleteTodo） | 各テストを独立させるため。テストの順番に依存しないようにする |
| テストメソッド名を日本語にした | 何をテストしているか一目でわかる。英語だと略称になりがちで意図が伝わりにくい |

### 単体テスト vs 全体テストの使い分け

| | 単体テスト（Unit） | 全体テスト（Feature） |
|---|---|---|
| 検証範囲 | Entity・UseCase 単体 | HTTPリクエスト〜レスポンス全体 |
| 速度 | 速い | 遅い（Laravel起動が必要） |
| 主な用途 | ビジネスルールの確認 | エンドポイントの動作確認 |
| DB | 不要 | 不要（FakeRepository使用） |

## 6.EloquentTodoRepository の完成（DB実装）

④ で「未実装」として置いていた `EloquentTodoRepository` を実装し、実際に DB に繋げる。

### 追加・変更したファイル

```
database/migrations/2026_04_26_XXXXXX_create_todos_table.php  ← todosテーブル定義
app/Adapters/Persistence/Models/TodoModel.php                  ← Eloquentモデル（新規）
app/Adapters/Persistence/Repositories/EloquentTodoRepository.php ← 実装（未実装→完成）
app/Providers/AppServiceProvider.php                           ← bindをEloquentに切り替え
tests/Feature/TodoApiTest.php                                  ← RefreshDatabase を追加
```

### migration（todosテーブル定義）

migration ファイルの作成コマンド：
```bash
docker compose -f docker/docker-compose.yml run --rm -w /app/src app php artisan make:migration create_todos_table
```
`create_todos_table` という名前で `database/migrations/` にファイルが自動生成される。
`create_` で始まる名前にすると Laravel が `Schema::create()` のひな形を自動で書いてくれる。

生成されたファイルにカラムを追記する：
```php
$table->string('id')->primary();      // UUIDを主キーにする
$table->string('title');
$table->boolean('completed')->default(false);
$table->timestamps();
```

migration 実行コマンド（実際にテーブルを作る）：
```bash
docker compose -f docker/docker-compose.yml run --rm -w /app/src app php artisan migrate
```

### TodoModel（Eloquentモデル）

```php
class TodoModel extends Model
{
    protected $table        = 'todos';
    protected $primaryKey   = 'id';
    public    $incrementing = false;   // 自動採番しない（UUIDを使うため）
    protected $keyType      = 'string';
    protected $fillable     = ['id', 'title', 'completed'];
    protected $casts        = ['completed' => 'boolean'];
}
```

### EloquentTodoRepository の実装内容

```php
// Before: throw new \LogicException('未実装');
// After:
public function save(Todo $todo): void
{
    TodoModel::updateOrCreate(
        ['id' => $todo->getId()],
        ['title' => $todo->getTitle(), 'completed' => $todo->isCompleted()]
    );
}

private function toEntity(TodoModel $model): Todo
{
    return new Todo($model->id, $model->title, $model->completed);
}
```

### AppServiceProvider の切り替え

```php
// Fake（DBなし）← 開発初期はこちら
// $this->app->singleton(TodoRepositoryInterface::class, FakeTodoRepository::class);

// Eloquent（DB使用）← DBに繋げるときはこちらに切り替える
$this->app->singleton(TodoRepositoryInterface::class, EloquentTodoRepository::class);
```

**なぜこう書いたのか**

| 実装 | 理由 |
|------|------|
| `$incrementing = false` にした | Laravel のデフォルトは AUTO_INCREMENT の数値ID。UUID を主キーにするには自動採番をオフにする必要がある |
| `updateOrCreate` を使った | 新規作成・更新どちらも `save()` 1メソッドで処理できる。作成か更新かを呼び出し側が意識しなくて済む |
| `toEntity()` メソッドで変換した | Eloquent モデル（外側の層）を Entity（内側の層）に変換する処理を1箇所に集約。複数メソッドで同じ変換を書かずに済む |
| `RefreshDatabase` を Feature テストに追加した | テスト実行前に migration を自動実行してテーブルを作り、テスト後にリセットする。これがないと「テーブルが存在しない」エラーになる |
| コメントアウトで Before を残した | Fake → Eloquent でどこが変わったか一目でわかるようにするため |

## 7.MySQL への切り替え

SQLite（ファイルDB）から MySQL（サーバー型DB）に切り替えた。変更したファイルは3つ。

### 変更ファイルと理由

#### Dockerfile
```dockerfile
# 追加
RUN docker-php-ext-install pdo_mysql
```
| 実装 | 理由 |
|------|------|
| `pdo_mysql` を追加した | PHP はデフォルトで SQLite ドライバを持っているが MySQL ドライバは別途インストールが必要 |

#### docker-compose.yml
```yaml
services:
  app:
    depends_on:
      db:
        condition: service_healthy  # db が起動完了してから app を起動

  db:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: todo
      MYSQL_ROOT_PASSWORD: secret
    ports:
      - "3306:3306"
    volumes:
      - db_data:/var/lib/mysql  # データ永続化
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "localhost", "-psecret"]
      interval: 5s
      retries: 10

volumes:
  db_data:
```

| 実装 | 理由 |
|------|------|
| `db` サービスを追加した | MySQL はサーバーとして常駐させる必要があるため、app とは別コンテナで動かす |
| `depends_on` + `healthcheck` にした | `depends_on` だけだとコンテナが「起動中」でも MySQL の初期化が終わっていないことがある。`service_healthy` にすることで完全に準備できてから app を起動する |
| `volumes: db_data` にした | コンテナを削除してもデータが消えないようにするため。ボリュームはコンテナとは独立して管理される |
| `ports: 3306:3306` にした | ホストの DB クライアント（TablePlus など）から直接 MySQL に接続して中身を確認できるようにするため |

#### .env
```
DB_CONNECTION=mysql
DB_HOST=db      # docker-compose.yml のサービス名がそのまま使える
DB_PORT=3306
DB_DATABASE=todo
DB_USERNAME=root
DB_PASSWORD=secret
```

| 実装 | 理由 |
|------|------|
| `DB_HOST=db` にした | Docker ネットワーク内ではサービス名がホスト名として解決される。`localhost` や `127.0.0.1` では app コンテナ自身を指してしまい接続できない |

### 起動・migration コマンド

```bash
# ビルド（Dockerfile を変更したとき）
docker compose -f docker/docker-compose.yml build

# 起動（db → app の順で自動起動）
docker compose -f docker/docker-compose.yml up -d

# migration 実行
docker compose -f docker/docker-compose.yml run --rm -w /app/src app php artisan migrate

# 停止
docker compose -f docker/docker-compose.yml down
```





