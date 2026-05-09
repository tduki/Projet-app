import { DomainError } from "../shared/DomainError";

export class Credits {
  readonly value: number;

  constructor(value: number) {
    if (!Number.isInteger(value) || value < 0) {
      throw new DomainError("CREDITS_INVALID", "Credits must be a non-negative integer.");
    }
    this.value = value;
  }

  add(other: Credits) {
    return new Credits(this.value + other.value);
  }

  subtract(other: Credits) {
    if (other.value > this.value) {
      throw new DomainError("CREDITS_INSUFFICIENT", "Insufficient credits.");
    }
    return new Credits(this.value - other.value);
  }
}

