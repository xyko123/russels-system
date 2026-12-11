require("dotenv").config();
const path = require("path");
const crypto = require("crypto");
const express = require("express");
const { db, initDB, isTursoCloud } = require("./db");

const app = express();
const PORT = process.env.PORT || 3000;

app.use(express.json({ limit: "5mb" }));
app.use(express.static(path.join(__dirname, "public")));

app.get("/api/health", (_req, res) => {
  res.json({
    ok: true,
    mode: isTursoCloud ? "turso" : "local-sqlite",
  });
});

app.get("/api/notes", async (req, res) => {
  try {
    const q = (req.query.q || "").trim();
    let result;
    if (q) {
      const pattern = `%${q}%`;
      result = await db.execute({
        sql: `SELECT id, title, content, created_at, updated_at
              FROM notes
              WHERE title LIKE ? OR content LIKE ?
              ORDER BY updated_at DESC`,
        args: [pattern, pattern],
      });
    } else {
      result = await db.execute(
        `SELECT id, title, content, created_at, updated_at
         FROM notes
         ORDER BY updated_at DESC`
      );
    }
    res.json({ notes: result.rows });
  } catch (err) {
    res.status(500).json({ error: err.message });
  }
});

app.get("/api/notes/:id", async (req, res) => {
  try {
    const result = await db.execute({
      sql: "SELECT id, title, content, created_at, updated_at FROM notes WHERE id = ?",
      args: [req.params.id],
    });
    if (result.rows.length === 0) {
      return res.status(404).json({ error: "Note not found" });
    }
    res.json({ note: result.rows[0] });
  } catch (err) {
    res.status(500).json({ error: err.message });
  }
});

app.post("/api/notes", async (req, res) => {
  try {
    const id = crypto.randomUUID();
    const title = (req.body.title || "Untitled Note").trim() || "Untitled Note";
    const content = req.body.content || `<h1>${title}</h1><p><br></p>`;
    const now = new Date().toISOString();

    await db.execute({
      sql: "INSERT INTO notes (id, title, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?)",
      args: [id, title, content, now, now],
    });

    res.status(201).json({
      note: { id, title, content, created_at: now, updated_at: now },
    });
  } catch (err) {
    res.status(500).json({ error: err.message });
  }
});

app.put("/api/notes/:id", async (req, res) => {
  try {
    const title = (req.body.title || "Untitled Note").trim() || "Untitled Note";
    const content = typeof req.body.content === "string" ? req.body.content : "";
    const now = new Date().toISOString();

    const result = await db.execute({
      sql: "UPDATE notes SET title = ?, content = ?, updated_at = ? WHERE id = ?",
      args: [title, content, now, req.params.id],
    });

    if (result.rowsAffected === 0) {
      return res.status(404).json({ error: "Note not found" });
    }

    res.json({
      note: { id: req.params.id, title, content, updated_at: now },
    });
  } catch (err) {
    res.status(500).json({ error: err.message });
  }
});

app.delete("/api/notes/:id", async (req, res) => {
  try {
    const result = await db.execute({
      sql: "DELETE FROM notes WHERE id = ?",
      args: [req.params.id],
    });
    if (result.rowsAffected === 0) {
      return res.status(404).json({ error: "Note not found" });
    }
    res.json({ ok: true });
  } catch (err) {
    res.status(500).json({ error: err.message });
  }
});

initDB()
  .then(() => {
    app.listen(PORT, () => {
      console.log(`Study Notepad running at http://localhost:${PORT} (${isTursoCloud ? "Turso Cloud" : "Local SQLite"})`);
    });
  })
  .catch((err) => {
    console.error("Failed to initialize database:", err);
    process.exit(1);
  });
