import { DomainError } from "./DomainError";

export class Id {
  readonly value: string;

  constructor(value: string) {
    if (!value || value.trim().length === 0) {
      throw new DomainError("ID_EMPTY", "Id must be a non-empty string.");
    }
    this.value = value;
  }

  toString() {
    return this.value;
  }
}

