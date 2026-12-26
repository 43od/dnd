PRAGMA foreign_keys = ON;

-- ============ USERS ============
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    login         TEXT NOT NULL UNIQUE,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'master' CHECK (role IN ('master','admin')),
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ============ MONSTERS ============
CREATE TABLE IF NOT EXISTS monsters (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id             INTEGER NULL REFERENCES users(id) ON DELETE CASCADE,
    name                 TEXT NOT NULL,
    type                 TEXT,
    size                 TEXT CHECK (size IN ('Tiny','Small','Medium','Large','Huge','Gargantuan')),
    cr                   REAL,
    ac                   INTEGER,
    hp                   INTEGER,
    hp_formula           TEXT,
    speed                INTEGER,
    str_score            INTEGER,
    dex_score            INTEGER,
    con_score            INTEGER,
    int_score            INTEGER,
    wis_score            INTEGER,
    cha_score            INTEGER,
    saving_throws        TEXT,
    skills               TEXT,
    damage_resistances   TEXT,
    damage_immunities    TEXT,
    condition_immunities TEXT,
    senses               TEXT,
    languages            TEXT,
    is_custom            INTEGER NOT NULL DEFAULT 0 CHECK (is_custom IN (0,1)),
    created_at           TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_monsters_type ON monsters(type);
CREATE INDEX IF NOT EXISTS idx_monsters_cr   ON monsters(cr);
CREATE INDEX IF NOT EXISTS idx_monsters_name ON monsters(name);

-- ============ ABILITIES ============
CREATE TABLE IF NOT EXISTS abilities (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    monster_id   INTEGER NOT NULL REFERENCES monsters(id) ON DELETE CASCADE,
    name         TEXT NOT NULL,
    description  TEXT,
    ability_type TEXT CHECK (ability_type IN ('action','bonus_action','reaction','passive')),
    recharge_min INTEGER,
    recharge_max INTEGER,
    is_spell     INTEGER NOT NULL DEFAULT 0 CHECK (is_spell IN (0,1))
);
CREATE INDEX IF NOT EXISTS idx_abilities_monster ON abilities(monster_id);

-- ============ ENCOUNTERS ============
CREATE TABLE IF NOT EXISTS encounters (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name        TEXT,
    round       INTEGER NOT NULL DEFAULT 1,
    turn_index  INTEGER NOT NULL DEFAULT 0,
    status      TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','finished')),
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    finished_at TEXT NULL
);
CREATE INDEX IF NOT EXISTS idx_encounters_owner_status ON encounters(owner_id, status);

-- ============ COMBATANTS ============
CREATE TABLE IF NOT EXISTS combatants (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    encounter_id INTEGER NOT NULL REFERENCES encounters(id) ON DELETE CASCADE,
    monster_id   INTEGER NULL REFERENCES monsters(id) ON DELETE SET NULL,
    name         TEXT NOT NULL,
    is_player    INTEGER NOT NULL DEFAULT 0 CHECK (is_player IN (0,1)),
    initiative   INTEGER,
    current_hp   INTEGER,
    max_hp       INTEGER,
    temp_hp      INTEGER NOT NULL DEFAULT 0,
    ac           INTEGER,
    position     INTEGER,
    is_alive     INTEGER NOT NULL DEFAULT 1 CHECK (is_alive IN (0,1)),
    notes        TEXT
);
CREATE INDEX IF NOT EXISTS idx_combatants_encounter ON combatants(encounter_id, position);

-- ============ CONDITIONS ============
CREATE TABLE IF NOT EXISTS conditions (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL UNIQUE,
    description TEXT
);

-- ============ COMBATANT_CONDITIONS (M:N) ============
CREATE TABLE IF NOT EXISTS combatant_conditions (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    combatant_id INTEGER NOT NULL REFERENCES combatants(id) ON DELETE CASCADE,
    condition_id INTEGER NOT NULL REFERENCES conditions(id) ON DELETE CASCADE,
    rounds_left  INTEGER NULL
);

-- ============ SPELL_SLOTS ============
CREATE TABLE IF NOT EXISTS spell_slots (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    combatant_id INTEGER NOT NULL REFERENCES combatants(id) ON DELETE CASCADE,
    level        INTEGER NOT NULL,
    slots_max    INTEGER NOT NULL,
    slots_used   INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_slots_combatant ON spell_slots(combatant_id);

-- ============ COMBATANT_ABILITIES (M:N) ============
CREATE TABLE IF NOT EXISTS combatant_abilities (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    combatant_id  INTEGER NOT NULL REFERENCES combatants(id) ON DELETE CASCADE,
    ability_id    INTEGER NOT NULL REFERENCES abilities(id) ON DELETE CASCADE,
    cooldown_left INTEGER NOT NULL DEFAULT 0,
    uses_left     INTEGER NULL
);

-- ============ DICE_ROLLS ============
CREATE TABLE IF NOT EXISTS dice_rolls (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    encounter_id INTEGER NULL REFERENCES encounters(id) ON DELETE CASCADE,
    combatant_id INTEGER NULL REFERENCES combatants(id) ON DELETE SET NULL,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    dice_type    TEXT NOT NULL,
    dice_count   INTEGER NOT NULL,
    modifier     INTEGER NOT NULL DEFAULT 0,
    result       INTEGER NOT NULL,
    rolls_json   TEXT,
    reason       TEXT,
    created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ============ ENCOUNTER_LOGS ============
CREATE TABLE IF NOT EXISTS encounter_logs (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    encounter_id INTEGER NOT NULL REFERENCES encounters(id) ON DELETE CASCADE,
    round        INTEGER,
    actor_id     INTEGER NULL REFERENCES combatants(id) ON DELETE SET NULL,
    target_id    INTEGER NULL REFERENCES combatants(id) ON DELETE SET NULL,
    event_type   TEXT CHECK (event_type IN ('damage','heal','roll','turn','condition','death','custom')),
    message      TEXT NOT NULL,
    created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_logs_encounter_round ON encounter_logs(encounter_id, round);