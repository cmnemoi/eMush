import { HttpClient } from "../gateway";

export class StubHttpClient implements HttpClient {
    askedUrls: string[] = [];

    private readonly answers = new Map<string, unknown>();
    private readonly failures = new Map<string, unknown>();

    answersTo({ url, data }: { url: string; data: unknown }): this {
        this.answers.set(url, data);

        return this;
    }

    failsOn({ url, failure }: { url: string; failure: unknown }): this {
        this.failures.set(url, failure);

        return this;
    }

    async get(url: string): Promise<{ data: unknown }> {
        this.askedUrls.push(url);

        const failure = this.matching(this.failures, url);
        if (failure) {
            throw failure;
        }

        return { data: this.matching(this.answers, url) };
    }

    private matching(entries: Map<string, unknown>, url: string): unknown {
        const [asked] = [...entries.keys()]
            .filter((endpoint) => url.includes(endpoint))
            .sort((one, other) => other.length - one.length);

        return asked === undefined ? undefined : entries.get(asked);
    }
}
