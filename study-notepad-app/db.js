const fs = require("fs");
const path = require("path");
const { createClient } = require("@libsql/client");

const dbUrl = (process.env.TURSO_DATABASE_URL || "file:./data/study-notepad.db").trim();
const authToken = (process.env.TURSO_AUTH_TOKEN || "").trim();

const isLocalFile = dbUrl.startsWith("file:");
if (isLocalFile) {
  const filePath = dbUrl.replace(/^file:/, "");
  const dir = path.dirname(path.resolve(__dirname, filePath));
  if (!fs.existsSync(dir)) {
    fs.mkdirSync(dir, { recursive: true });
  }
}

const db = createClient({
  url: dbUrl,
  authToken: authToken || undefined,
});

const DEFAULT_NOTE_HTML = `<h1>Study Notes</h1>
<p>Paste your lessons here, or use <strong>Open .txt</strong> to load a file. Everything saves automatically to your <strong>Turso / SQLite</strong> database.</p>
<blockquote><strong>Tip:</strong> Select text and press <strong>Highlight</strong> for exam keywords. Press <strong>&lt;/&gt; Code</strong> to drop in a code block, then paste your code inside it.</blockquote>
<h2>Example: Code Block</h2>
<pre><code>fun main() {
    val items = listOf("Model", "View", "ViewModel")
    items.forEach { println(it) }
}</code></pre>
<p>Hover over any code block to get a <mark>Copy</mark> button. Press <code>Tab</code> inside code to indent.</p>`;

async function initDB() {
  await db.execute(`
    CREATE TABLE IF NOT EXISTS notes (
      id TEXT PRIMARY KEY,
      title TEXT NOT NULL,
      content TEXT NOT NULL,
      created_at TEXT NOT NULL,
      updated_at TEXT NOT NULL
    )
  `);

  const countResult = await db.execute("SELECT COUNT(*) AS count FROM notes");
  const count = Number(countResult.rows[0]?.count ?? 0);

  if (count === 0) {
    const now = new Date().toISOString();
    await db.execute({
      sql: "INSERT INTO notes (id, title, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?)",
      args: ["welcome-note", "Study Notes", DEFAULT_NOTE_HTML, now, now],
    });
  }
}

module.exports = {
  db,
  initDB,
  isTursoCloud: !isLocalFile,
};
