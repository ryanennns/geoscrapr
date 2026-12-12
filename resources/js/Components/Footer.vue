<!-- Footer Component -->
<template>
    <footer
        class="border-t border-gray-200 bg-white py-10 text-gray-900 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-100"
    >
        <div class="mx-auto max-w-7xl px-4 md:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-8">
                <div class="mb-6 md:mb-0">
                    <h3
                        class="mb-3 text-sm font-semibold text-gray-900 dark:text-white"
                    >
                        About GeoScrapr
                    </h3>
                    <p
                        class="text-sm leading-relaxed text-gray-500 dark:text-gray-400"
                    >
                        Every day at midnight Eastern Time, this application
                        scrapes the official GeoGuessr APIs for updated player
                        and team rating data. This is then aggregated into
                        rating changes and daily snapshots. For more information
                        about the implementation details of this app, see the
                        open source GitHub repository.
                    </p>
                </div>

                <div class="mb-6 md:mb-0">
                    <h3
                        class="mb-3 text-sm font-semibold text-gray-900 dark:text-white"
                    >
                        Quick Links
                    </h3>
                    <ul class="space-y-2">
                        <li>
                            <p
                                class="text-sm text-gray-500 hover:cursor-default dark:text-gray-400"
                            >
                                <a
                                    href="/"
                                    class="transition hover:text-gray-900 dark:hover:text-white"
                                    >Home</a
                                >
                            </p>
                        </li>
                        <li>
                            <p
                                class="text-sm text-gray-500 hover:cursor-default dark:text-gray-400"
                            >
                                <s>Player Search</s>
                            </p>
                        </li>
                        <li>
                            <p
                                class="text-sm text-gray-500 hover:cursor-default dark:text-gray-400"
                            >
                                <s>Stats Archive</s>
                            </p>
                        </li>
                    </ul>
                </div>

                <div class="mb-6 md:mb-0">
                    <h3
                        class="mb-3 text-sm font-semibold text-gray-900 dark:text-white"
                    >
                        Resources
                    </h3>
                    <ul class="space-y-2">
                        <li class="mb-1">
                            <a
                                target="_blank"
                                href="https://geoguessr.com"
                                class="text-sm text-gray-500 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                            >
                                Official GeoGuessr Site
                            </a>
                        </li>
                        <li class="mb-1">
                            <a
                                target="_blank"
                                href="https://github.com/ryanennns/geoscrapr"
                                class="text-sm text-gray-500 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                            >
                                GitHub Repository
                            </a>
                        </li>
                        <li class="mb-1">
                            <a
                                target="_blank"
                                href="https://en.wikipedia.org/wiki/Elo_rating_system"
                                class="text-sm text-gray-500 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                            >
                                Rating System, Explained
                            </a>
                        </li>
                        <li class="mb-1">
                            <a
                                target="_blank"
                                href="https://www.plonkit.net/beginners-guide"
                                class="text-sm text-gray-500 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                            >
                                Learn GeoGuessr
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <div class="flex items-start gap-3">
                        <h3
                            class="mb-3 text-sm font-semibold text-gray-900 dark:text-white"
                        >
                            Connect
                        </h3>
                        <a
                            target="_blank"
                            href="https://github.com/ryanennns"
                            class="text-gray-400 transition hover:text-gray-900 dark:text-gray-500 dark:hover:text-white"
                        >
                            <span class="sr-only">GitHub</span>
                            <svg
                                class="h-5 w-5"
                                fill="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"
                                    clip-rule="evenodd"
                                ></path>
                            </svg>
                        </a>
                    </div>
                    <p
                        class="text-sm leading-relaxed text-gray-500 dark:text-gray-400"
                    >
                        Questions? Feedback? Found a bug?
                        <br />
                        <a
                            target="_blank"
                            href="mailto:ryanennns@gmail.com"
                            class="font-medium text-emerald-700 hover:text-emerald-600 dark:text-emerald-400 dark:hover:text-emerald-300"
                        >
                            Email me!
                        </a>
                    </p>
                </div>
            </div>

            <div
                class="mt-10 border-t border-gray-200 pt-6 dark:border-gray-800"
            >
                <div
                    class="flex flex-col md:flex-row justify-between items-center"
                >
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        This website is not affiliated with GeoGuessr in any
                        capacity.
                    </p>
                    <div class="mt-4 md:mt-0">
                        <ul
                            class="flex flex-wrap justify-center gap-x-6 gap-y-1"
                        >
                            <li>
                                <a
                                    target="_blank"
                                    class="text-xs text-gray-400 hover:cursor-default dark:text-gray-500"
                                >
                                    I don't have any of these lol -->
                                </a>
                            </li>
                            <li>
                                <a
                                    target="_blank"
                                    href="#"
                                    class="text-xs text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                >
                                    <s>Privacy Policy</s>
                                </a>
                            </li>
                            <li>
                                <a
                                    target="_blank"
                                    href="#"
                                    class="text-xs text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                >
                                    <s>Terms of Service</s>
                                </a>
                            </li>
                            <li>
                                <a
                                    target="_blank"
                                    href="#"
                                    class="text-xs text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                >
                                    <s>Data Policy</s>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div
                    class="mt-4 text-center text-xs text-gray-400 tabular-nums md:text-left dark:text-gray-500"
                >
                    Last data update: {{ date }} | API Status:
                    <span
                        v-show="successful"
                        class="font-medium text-emerald-600 dark:text-emerald-400"
                        >Operational</span
                    >
                    <span
                        v-show="!successful"
                        class="font-medium text-red-600 dark:text-red-400"
                        >Busted</span
                    >
                </div>
            </div>
        </div>
    </footer>
</template>

<script setup lang="ts">
import { onMounted, ref } from "vue";
import { useApiClient } from "@/Composables/useApiClient.ts";

const date = ref<string>("");
const successful = ref<boolean>(false);

const { getLastUpdated } = useApiClient();

onMounted(async () => {
    const lastUpdated = await getLastUpdated();

    if (lastUpdated.error) {
        successful.value = false;

        return;
    }

    if (lastUpdated?.data?.date === undefined) {
        successful.value = false;

        return;
    }

    successful.value = true;
    date.value = formatDate(new Date(lastUpdated.data.date));
});

const formatDate = (date: Date): string => {
    return new Intl.DateTimeFormat("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    }).format(date);
};
</script>
