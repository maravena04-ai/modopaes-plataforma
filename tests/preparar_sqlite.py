"""Convierte database/*.sql a SQLite para las pruebas de humo (sin servidor MySQL)."""
import re, os
R = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
s = open(os.path.join(R, "database/01_esquema.sql"), encoding="utf-8").read()
s = re.sub(r"ENGINE=InnoDB[^;]*;", ";", s)
s = re.sub(r" COMMENT '[^']*'", "", s)
s = re.sub(r"(BIG)?INT UNSIGNED NOT NULL AUTO_INCREMENT", "INTEGER PRIMARY KEY AUTOINCREMENT", s)
s = re.sub(r",\n\s*PRIMARY KEY \(id\)", "", s)
s = re.sub(r",\n\s*(UNIQUE )?KEY [a-z_]+ \(([^)]*)\)", lambda m: (",\n  UNIQUE (" + m.group(2) + ")") if m.group(1) else "", s)
s = re.sub(r"SET [A-Z_ =0-9a-z]+;", "", s).replace("ON UPDATE CASCADE", "")
t = open(os.path.join(R, "database/02_semilla.sql"), encoding="utf-8").read().replace("SET NAMES utf8mb4;", "")
t = re.sub(r"\nON DUPLICATE KEY UPDATE[^;]*;", ";", t)
open("/tmp/esq_sqlite.sql", "w").write(s)
open("/tmp/sem_sqlite.sql", "w").write(t)
