ALTER TABLE abilities ADD COLUMN damage_formula TEXT;
ALTER TABLE abilities ADD COLUMN spell_slot_level INTEGER;
ALTER TABLE abilities ADD COLUMN attack_bonus INTEGER;

CREATE TABLE IF NOT EXISTS monster_spell_slots (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    monster_id   INTEGER NOT NULL REFERENCES monsters(id) ON DELETE CASCADE,
    level        INTEGER NOT NULL,
    slots_max    INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_mss_monster ON monster_spell_slots(monster_id);