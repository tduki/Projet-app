"use strict";
Object.defineProperty(exports, "__esModule", { value: true });
const vitest_1 = require("vitest");
const ReservationService_1 = require("../src/application/reservations/ReservationService");
const Credits_1 = require("../src/domain/credits/Credits");
const CreditsLedgerService_1 = require("../src/domain/credits/CreditsLedgerService");
const Resource_1 = require("../src/domain/resources/Resource");
const Id_1 = require("../src/domain/shared/Id");
const User_1 = require("../src/domain/users/User");
class InMemoryUserRepo {
    users = new Map();
    async getById(id) {
        return this.users.get(id.value) ?? null;
    }
    async list() {
        return [...this.users.values()];
    }
    async save(user) {
        this.users.set(user.id.value, user);
    }
}
class InMemoryResourceRepo {
    items = new Map();
    async getById(id) {
        return this.items.get(id.value) ?? null;
    }
    async list() {
        return [...this.items.values()];
    }
    async save(resource) {
        this.items.set(resource.id.value, resource);
    }
}
class InMemoryReservationRepo {
    items = new Map();
    async getById(id) {
        return this.items.get(id.value) ?? null;
    }
    async listByResource(_resourceId, _timeRange) {
        return [];
    }
    async listByUser(userId) {
        return [...this.items.values()].filter((r) => r.userId.value === userId.value);
    }
    async save(reservation) {
        this.items.set(reservation.id.value, reservation);
    }
}
class FixedClock {
    fixed;
    constructor(fixed) {
        this.fixed = fixed;
    }
    now() {
        return this.fixed;
    }
}
// Stub: deterministic pricing for test
class StubPricingPolicy {
    credits;
    constructor(credits) {
        this.credits = credits;
    }
    price(_resources, _timeRange) {
        return new Credits_1.Credits(this.credits);
    }
}
// Mock: assert repository interactions
class MockLedgerRepo {
    balance;
    added = [];
    constructor(balance) {
        this.balance = balance;
    }
    async add(entry) {
        this.added.push(entry);
        // update balance for realism
        if (entry.direction === "CREDIT")
            this.balance += entry.amount.value;
        else
            this.balance -= entry.amount.value;
    }
    async getBalance(_userId) {
        return new Credits_1.Credits(Math.max(this.balance, 0));
    }
}
(0, vitest_1.describe)("ReservationService", () => {
    (0, vitest_1.it)("creates reservation and debits credits (Stub pricing + Mock ledger)", async () => {
        const users = new InMemoryUserRepo();
        const resources = new InMemoryResourceRepo();
        const reservations = new InMemoryReservationRepo();
        const ledgerRepo = new MockLedgerRepo(100);
        const ledger = new CreditsLedgerService_1.CreditsLedgerService(ledgerRepo);
        const clock = new FixedClock(new Date("2026-04-15T10:00:00.000Z"));
        await users.save(new User_1.User({ id: new Id_1.Id("u1"), name: "Alice" }));
        await resources.save(new Resource_1.Resource({ id: new Id_1.Id("room1"), kind: "ROOM", name: "Room A", baseCreditsPerHour: 10 }));
        const service = new ReservationService_1.ReservationService({
            userRepository: users,
            resourceRepository: resources,
            reservationRepository: reservations,
            creditsLedger: ledger,
            pricingPolicy: new StubPricingPolicy(30),
            clock
        });
        const reservation = await service.createReservation({
            userId: "u1",
            resourceIds: ["room1"],
            start: "2026-04-20T10:00:00.000Z",
            end: "2026-04-20T11:00:00.000Z"
        });
        (0, vitest_1.expect)(reservation.debitedCredits.value).toBe(30);
        (0, vitest_1.expect)(ledgerRepo.added.length).toBe(1);
        (0, vitest_1.expect)(ledgerRepo.added[0].direction).toBe("DEBIT");
        (0, vitest_1.expect)(ledgerRepo.added[0].amount.value).toBe(30);
    });
});
