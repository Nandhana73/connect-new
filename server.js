const express = require('express');
const sqlite3 = require('sqlite3').verbose();
const bcrypt = require('bcrypt');
const session = require('express-session');
const path = require('path');

const app = express();
const port = 3000;

// Database connection
const db = new sqlite3.Database('./auth.db', (err) => {
  if (err) {
    console.error('Database connection failed:', err);
    return;
  }
  console.log('Connected to SQLite database');
  // Create tables if not exist
  db.run(`CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE,
    email TEXT UNIQUE,
    password TEXT,
    whatsapp_num TEXT,
    instagram_link TEXT,
    linkedin_link TEXT
  )`);
  db.run(`CREATE TABLE IF NOT EXISTS groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  )`);
  db.run(`CREATE TABLE IF NOT EXISTS group_members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    group_id INTEGER,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (group_id) REFERENCES groups(id)
  )`);
});

// Middleware
app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use(session({
  secret: 'your-secret-key',
  resave: false,
  saveUninitialized: true
}));
app.use(express.static(__dirname));

// Set view engine
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

// Routes
app.get('/', (req, res) => {
  res.sendFile(path.join(__dirname, 'index.html'));
});

app.get('/signin.html', (req, res) => {
  res.sendFile(path.join(__dirname, 'signin.html'));
});

app.get('/signup.html', (req, res) => {
  res.sendFile(path.join(__dirname, 'signup.html'));
});

// Login route
app.post('/login', (req, res) => {
  const { username, password } = req.body;
  const sql = 'SELECT * FROM users WHERE username = ?';
  db.get(sql, [username], async (err, user) => {
    if (err) {
      console.error(err);
      return res.status(500).send('Server error');
    }
    if (!user) {
      return res.send('Invalid username or password');
    }
    const match = await bcrypt.compare(password, user.password);
    if (match) {
      req.session.logged_in = true;
      req.session.user_id = user.id;
      req.session.username = user.username;
      res.redirect('/home');
    } else {
      res.send('Invalid username or password');
    }
  });
});

// Register route
app.post('/register', async (req, res) => {
  const { username, email, password, whatsapp_num, instagram_link, linkedin_link } = req.body;
  const hashedPassword = await bcrypt.hash(password, 10);
  const sql = 'INSERT INTO users (username, email, password, whatsapp_num, instagram_link, linkedin_link) VALUES (?, ?, ?, ?, ?, ?)';
  db.run(sql, [username, email, hashedPassword, whatsapp_num, instagram_link, linkedin_link], function(err) {
    if (err) {
      console.error(err);
      return res.send('Error registering user');
    }
    res.redirect('/signin.html');
  });
});

// Home route
app.get('/home', (req, res) => {
  if (!req.session.logged_in) {
    return res.redirect('/signin.html');
  }
  // Fetch all groups with member count
  const sql = 'SELECT groups.*, COUNT(group_members.user_id) as member_count FROM groups LEFT JOIN group_members ON groups.id = group_members.group_id GROUP BY groups.id';
  db.all(sql, [], (err, results) => {
    if (err) {
      console.error(err);
      return res.status(500).send('Server error');
    }
    let processed = 0;
    if (results.length === 0) {
      return res.render('home', { groups: [], username: req.session.username });
    }
    results.forEach(group => {
      const memberSql = 'SELECT id FROM group_members WHERE group_id = ? AND user_id = ?';
      db.get(memberSql, [group.id, req.session.user_id], (err, row) => {
        if (err) console.error(err);
        group.is_member = !!row;
        processed++;
        if (processed === results.length) {
          res.render('home', { groups: results, username: req.session.username });
        }
      });
    });
  });
});

// Group route
app.get('/group', (req, res) => {
  if (!req.session.logged_in) {
    return res.redirect('/signin.html');
  }
  const groupId = req.query.id;
  if (!groupId) {
    return res.send('Invalid group ID');
  }
  // Fetch group details
  const groupSql = 'SELECT * FROM groups WHERE id = ?';
  db.get(groupSql, [groupId], (err, group) => {
    if (err || !group) {
      return res.send('Group not found');
    }
    // Fetch members
    const membersSql = 'SELECT users.username, users.whatsapp_num, users.instagram_link, users.linkedin_link FROM group_members JOIN users ON group_members.user_id = users.id WHERE group_members.group_id = ?';
    db.all(membersSql, [groupId], (err, members) => {
      if (err) {
        return res.status(500).send('Server error');
      }
      res.render('group', { group, members });
    });
  });
});

// Join group route
app.post('/join_group', (req, res) => {
  if (!req.session.logged_in) {
    return res.redirect('/signin.html');
  }
  const { group_id } = req.body;
  const sql = 'INSERT INTO group_members (user_id, group_id) VALUES (?, ?)';
  db.run(sql, [req.session.user_id, group_id], function(err) {
    if (err) {
      console.error(err);
      return res.send('Error joining group');
    }
    res.redirect('/home');
  });
});

// Logout
app.get('/logout', (req, res) => {
  req.session.destroy();
  res.redirect('/');
});

app.listen(port, () => {
  console.log(`Server running at http://localhost:${port}`);
});