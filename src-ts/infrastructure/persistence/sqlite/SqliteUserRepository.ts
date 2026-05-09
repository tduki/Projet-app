import { User } from "../../../domain/users/User";
import { UserRepository } from "../../../domain/users/UserRepository";
import { Id } from "../../../domain/shared/Id";
import { SqliteBase } from "./SqliteBase";

export class SqliteUserRepository extends SqliteBase implements UserRepository {
  async getById(id: Id) {
    const row = this.db.prepare("SELECT id, name FROM users WHERE id = ?").get(id.value) as
      | { id: string; name: string }
      | undefined;
    return row ? new User({ id: new Id(row.id), name: row.name }) : null;
  }

  async list() {
    const rows = this.db.prepare("SELECT id, name FROM users ORDER BY name").all() as {
      id: string;
      name: string;
    }[];
    return rows.map((r) => new User({ id: new Id(r.id), name: r.name }));
  }

  async save(user: User) {
    this.db
      .prepare("INSERT INTO users (id, name) VALUES (?, ?) ON CONFLICT(id) DO UPDATE SET name=excluded.name")
      .run(user.id.value, user.name);
  }
}

