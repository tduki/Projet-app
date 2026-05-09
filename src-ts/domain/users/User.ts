import { Id } from "../shared/Id";

export class User {
  readonly id: Id;
  name: string;

  constructor(params: { id: Id; name: string }) {
    this.id = params.id;
    this.name = params.name;
  }
}

