const express = require("express");
const router = express.Router();
const db = require("../config/db");
const bcrypt = require("bcrypt");

// register
router.post("/register", async (req, res) => {
  try {
    const { name, email, phone, password } = req.body;
    if (!name || !email || !phone || !password) return res.status(400).json({ error: "Missing fields" });

    const [exists] = await db.query("SELECT id FROM users WHERE email = ? OR phone = ?", [email, phone]);
    if (exists.length) return res.status(400).json({ error: "Email or phone already used" });

    const hash = await bcrypt.hash(password, 10);
    await db.query("INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)", [name, email, phone, hash]);
    res.json({ message: "Registered successfully" });
  } catch (err) {
    console.error(err);
    res.status(500).json({ error: "Server error" });
  }
});

// login
router.post("/login", async (req, res) => {
  try {
    const { emailOrPhone, password } = req.body;
    if (!emailOrPhone || !password) return res.status(400).json({ error: "Missing fields" });

    const [rows] = await db.query("SELECT id, name, email, phone, password_hash FROM users WHERE email = ? OR phone = ?", [emailOrPhone, emailOrPhone]);
    if (!rows.length) return res.status(400).json({ error: "Invalid credentials" });

    const user = rows[0];
    const ok = await bcrypt.compare(password, user.password_hash);
    if (!ok) return res.status(400).json({ error: "Invalid credentials" });

    req.session.user = { id: user.id, name: user.name, email: user.email, phone: user.phone };
    res.json({ message: "Logged in", user: req.session.user });
  } catch (err) {
    console.error(err);
    res.status(500).json({ error: "Server error" });
  }
});

// logout
router.post("/logout", (req, res) => {
  req.session.destroy(() => res.json({ message: "Logged out" }));
});

// get current user
router.get("/me", (req, res) => {
  if (req.session.user) return res.json({ user: req.session.user });
  res.status(401).json({ error: "Not logged in" });
});

module.exports = router;
