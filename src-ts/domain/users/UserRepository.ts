import { Id } from "../shared/Id";
import { User } from "./User";

export interface UserRepository {
  getById(id: Id): Promise<User | null>;
  list(): Promise<User[]>;
  save(user: User): Promise<void>;
}

