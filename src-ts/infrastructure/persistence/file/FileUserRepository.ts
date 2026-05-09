import { User } from "../../../domain/users/User";
import { UserRepository } from "../../../domain/users/UserRepository";
import { Id } from "../../../domain/shared/Id";
import { JsonStore } from "./JsonStore";

type UserRow = { id: string; name: string };

export class FileUserRepository implements UserRepository {
  private readonly store: JsonStore<UserRow>;

  constructor(dataDir: string) {
    this.store = new JsonStore<UserRow>(dataDir, "users.json");
  }

  async getById(id: Id) {
    const row = this.store.readAll().find((u) => u.id === id.value);
    return row ? new User({ id: new Id(row.id), name: row.name }) : null;
  }

  async list() {
    return this.store.readAll().map((u) => new User({ id: new Id(u.id), name: u.name }));
  }

  async save(user: User) {
    this.store.upsert({ id: user.id.value, name: user.name });
  }
}

