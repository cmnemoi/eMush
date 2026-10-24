import { describe, expect, it } from "vitest";
import { createStore } from "vuex";
import { createUserProfileModule } from "./store";
import { emptyShipHistoryFilters, ShipHistory } from "./models";

describe("User profile store", () => {
    it("initializes with default state", () => {
        const store = createStore({
            modules: {
                userProfile: createUserProfileModule(
                    () => Promise.resolve({ data: [], totalItems: 0 }),
                    (userId: string) => Promise.resolve({
                        id: 0,
                        userId: userId,
                        username: `user_${userId}`
                    }),
                    () => Promise.resolve([]),
                    () => Promise.resolve({ shipEndCauses: [], playerEndCauses: [], highlights: [] })
                )
            }
        });

        expect(store.state.userProfile.loading).toBe(false);
        expect(store.state.userProfile.shipsHistory).toEqual({ data: [], totalItems: 0 });
    });

    it("should load ships history", async () => {
        const shipsHistory: ShipHistory = {
            data: [{
                character: "andie",
                dayDeath: 4,
                cycleDeath: 2,
                highlights: [],
                triumph: "29 :triumph:",
                endCause: "Supernova",
                endCauseKey: "super_nova",
                shipEndDay: 4,
                shipEndCycle: 2,
                shipEndCauseKey: "super_nova",
                isMush: false,
                daedalusId: 1
            }],
            totalItems: 1
        };
        const store = createStore({
            modules: {
                userProfile: createUserProfileModule(
                    () => Promise.resolve(shipsHistory),
                    (userId: string) => Promise.resolve({
                        id: 0,
                        userId: userId,
                        username: `user_${userId}`
                    }),
                    () => Promise.resolve([]),
                    () => Promise.resolve({ shipEndCauses: [], playerEndCauses: [], highlights: [] })
                )
            }
        });

        await store.dispatch("userProfile/loadShipsHistory", {
            userId: "1",
            page: 1,
            itemsPerPage: 10,
            language: "fr",
            filters: emptyShipHistoryFilters()
        });

        expect(store.state.userProfile.loading).toBe(false);
        expect(store.state.userProfile.shipsHistory).toEqual(shipsHistory);
    });

    it("should load user", async () => {
        const store = createStore({
            modules: {
                userProfile: createUserProfileModule(
                    () => Promise.resolve({ data: [], totalItems: 0 }),
                    (userId: string) => Promise.resolve({
                        id: 0,
                        userId: userId,
                        username: `user_${userId}`
                    }),
                    () => Promise.resolve([]),
                    () => Promise.resolve({ shipEndCauses: [], playerEndCauses: [], highlights: [] })
                )
            }
        });

        await store.dispatch("userProfile/loadUser", "1");

        expect(store.state.userProfile.user.username).toBe("user_1");
    });

    it("should load character activity", async () => {
        const characterActivity = [
            { character: "mush", cycles: 20, ships: 3, skills: [{ key: "saboteur", name: "Saboteur", count: 2 }] },
            { character: "paola", cycles: 10, ships: 1, skills: [] }
        ];
        const store = createStore({
            modules: {
                userProfile: createUserProfileModule(
                    () => Promise.resolve({ data: [], totalItems: 0 }),
                    (userId: string) => Promise.resolve({
                        id: 0,
                        userId: userId,
                        username: `user_${userId}`
                    }),
                    () => Promise.resolve(characterActivity),
                    () => Promise.resolve({ shipEndCauses: [], playerEndCauses: [], highlights: [] })
                )
            }
        });

        await store.dispatch("userProfile/loadCharacterActivity", { userId: "1", language: "fr" });

        expect(store.getters["userProfile/characterActivity"]).toEqual(characterActivity);
    });

    it("should load the filter options of the ships history", async () => {
        const filterOptions = { shipEndCauses: ["sol_return"], playerEndCauses: ["abandoned", "sol_return"], highlights: ["mush", "pilgred"] };
        const store = createStore({
            modules: {
                userProfile: createUserProfileModule(
                    () => Promise.resolve({ data: [], totalItems: 0 }),
                    (userId: string) => Promise.resolve({
                        id: 0,
                        userId: userId,
                        username: `user_${userId}`
                    }),
                    () => Promise.resolve([]),
                    () => Promise.resolve(filterOptions)
                )
            }
        });

        await store.dispatch("userProfile/loadShipsHistoryFilterOptions", "1");

        expect(store.getters["userProfile/shipsHistoryFilterOptions"]).toEqual(filterOptions);
    });

    it("should keep the latest ships history when an older load answers last", async () => {
        const answers: ((shipsHistory: ShipHistory) => void)[] = [];
        const store = createStore({
            modules: {
                userProfile: createUserProfileModule(
                    () => new Promise(resolve => answers.push(resolve)),
                    (userId: string) => Promise.resolve({
                        id: 0,
                        userId: userId,
                        username: `user_${userId}`
                    }),
                    () => Promise.resolve([]),
                    () => Promise.resolve({ shipEndCauses: [], playerEndCauses: [], highlights: [] })
                )
            }
        });
        const load = () => store.dispatch("userProfile/loadShipsHistory", {
            userId: "1",
            page: 1,
            itemsPerPage: 10,
            language: "fr",
            filters: emptyShipHistoryFilters()
        });

        const olderLoad = load();
        const latestLoad = load();
        answers[1]({ data: [], totalItems: 2 });
        await latestLoad;
        answers[0]({ data: [], totalItems: 1 });
        await olderLoad;

        expect(store.state.userProfile.shipsHistory.totalItems).toBe(2);
        expect(store.state.userProfile.loading).toBe(false);
    });
});
