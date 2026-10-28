<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Example = { id: number; label: string; text: string };
type Classification = {
    id: number;
    predicted: string;
    method: 'tfidf' | 'llm';
    score: number;
    threshold: number;
    llm_attempted: boolean;
    fallback_reason: string | null;
    nearest_example: { label: string; text: string };
};

const props = defineProps<{ examples: Example[] }>();
const ticket = ref('');
const result = ref<Classification | null>(null);
const error = ref('');
const isLoading = ref(false);
const categories = ['billing', 'shipping', 'product'];
const exampleCount = computed(() => props.examples.length);

const suggestions = [
    'My package says delivered, but it never arrived at my door.',
    'I was charged twice for my monthly plan this morning.',
    'The wireless keyboard will not connect to my laptop.',
];

function useSuggestion(value: string) {
    ticket.value = value;
    result.value = null;
    error.value = '';
}

async function classifyTicket() {
    if (isLoading.value || !ticket.value.trim()) return;

    isLoading.value = true;
    error.value = '';
    result.value = null;

    try {
        const response = await fetch('/classify', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':
                    document.querySelector<HTMLMetaElement>(
                        'meta[name="csrf-token"]',
                    )?.content ?? '',
            },
            body: JSON.stringify({ text: ticket.value.trim() }),
        });
        const payload = await response.json();

        if (!response.ok) {
            error.value =
                payload.errors?.text?.[0] ??
                payload.message ??
                'We could not classify that ticket. Please try again.';
            return;
        }

        result.value = payload as Classification;
    } catch {
        error.value =
            'We could not reach the classifier. Check your connection and try again.';
    } finally {
        isLoading.value = false;
    }
}
</script>

<template>
    <Head title="Few Shot Lab — Harbor Desk" />

    <div class="min-h-screen bg-[#f5f6f8] text-[#17212e]">
        <header class="border-b border-[#e4e8ec] bg-white">
            <div
                class="mx-auto flex h-[76px] max-w-[1440px] items-center justify-between px-5 sm:px-8 lg:px-12"
            >
                <a
                    href="/"
                    class="flex items-center gap-3"
                    aria-label="Few Shot Lab home"
                >
                    <span
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#2457d6] text-white shadow-sm shadow-blue-900/15"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            class="h-5 w-5"
                            aria-hidden="true"
                        >
                            <path
                                d="M7 4.75h7.5L19 9.3v9.95a.0.0 0 0 1-1 0H7a2 2 0 0 1-2-2v-10.5a2 2 0 0 1 2-2Z"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linejoin="round"
                            />
                            <path
                                d="M14 5v4.5h4.5M8.5 13h7M8.5 16h4"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>
                    <span>
                        <span
                            class="block text-[15px] font-bold tracking-[-0.03em]"
                            >Harbor Desk</span
                        >
                        <span
                            class="block text-[11px] font-medium tracking-[0.02em] text-[#8791a0]"
                            >FEW SHOT LAB</span
                        >
                    </span>
                </a>

                <div class="flex items-center gap-3">
                    <span
                        class="hidden items-center gap-2 rounded-full border border-[#e6eaf0] px-3.5 py-2 text-[11px] font-semibold tracking-[0.06em] text-[#637083] sm:flex"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full bg-[#2ca77a]"
                        ></span>
                        INTERACTIVE AI DEMO
                    </span>
                    <a
                        href="https://github.com/oscarmmi/few-shot-lab"
                        target="_blank"
                        rel="noreferrer"
                        class="flex h-10 items-center gap-2 rounded-xl border border-[#e6eaf0] px-3 text-sm font-semibold text-[#465365] transition hover:border-[#cdd5df] hover:bg-[#f8f9fb]"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="currentColor"
                            class="h-[17px] w-[17px]"
                            aria-hidden="true"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M12 .75a11.25 11.25 0 0 0-3.56 21.92c.56.1.77-.24.77-.54v-2.1c-3.14.68-3.8-1.33-3.8-1.33-.51-1.3-1.25-1.65-1.25-1.65-1.02-.7.08-.69.08-.69 1.13.08 1.73 1.16 1.73 1.16 1 1.72 2.62 1.22 3.26.93.1-.72.39-1.22.71-1.5-2.5-.29-5.13-1.25-5.13-5.56 0-1.23.44-2.24 1.16-3.03-.12-.29-.5-1.44.11-3 0 0 .95-.3 3.1 1.16a10.76 10.76 0 0 1 5.64 0c2.15-1.46 3.1-1.16 3.1-1.16.62 1.56.23 2.71.11 3 .72.79 1.16 1.8 1.16 3.03 0 4.32-2.64 5.26-5.15 5.55.4.35.76 1.03.76 2.08v3.1c0 .3.2.65.77.54A11.25 11.25 0 0 0 12 .75Z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <span class="hidden sm:inline">View source</span>
                    </a>
                </div>
            </div>
        </header>

        <main
            class="mx-auto max-w-[1440px] px-5 pt-10 pb-16 sm:px-8 lg:px-12 lg:pt-[58px]"
        >
            <div
                class="mb-8 flex flex-col justify-between gap-5 md:mb-9 md:flex-row md:items-end"
            >
                <div class="max-w-2xl">
                    <div
                        class="mb-3 flex items-center gap-2 text-[11px] font-bold tracking-[0.14em] text-[#2457d6]"
                    >
                        <span class="h-px w-5 bg-[#2457d6]"></span>
                        SUPPORT INTELLIGENCE / 001
                    </div>
                    <h1
                        class="text-[34px] leading-[1.12] font-semibold tracking-[-0.055em] text-[#15202d] sm:text-[42px]"
                    >
                        A little context goes a long way.
                    </h1>
                    <p
                        class="mt-3 max-w-[590px] text-[15px] leading-7 text-[#6d7888]"
                    >
                        See how a handful of labeled examples can teach a model
                        to route customer support tickets — before an LLM ever
                        gets involved.
                    </p>
                </div>
                <div
                    class="flex items-center gap-3 rounded-2xl border border-[#e4e8ec] bg-white px-4 py-3 shadow-[0_3px_12px_rgba(21,32,45,0.025)]"
                >
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#edf2ff] text-[#2457d6]"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            class="h-[18px] w-[18px]"
                            aria-hidden="true"
                        >
                            <path
                                d="M4.5 18.5V12m5 6.5V7m5 11.5v-4m5 4V5.5"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                            />
                        </svg>
                    </span>
                    <div>
                        <span
                            class="block text-[19px] leading-5 font-bold tracking-[-0.04em] text-[#1d2a3a]"
                            >{{ exampleCount }}
                            <span
                                class="text-[13px] font-semibold tracking-normal text-[#8290a1]"
                                >examples</span
                            ></span
                        >
                        <span
                            class="mt-1 block text-[11px] font-medium text-[#8c97a5]"
                            >3 labels · 3 examples each</span
                        >
                    </div>
                </div>
            </div>

            <div
                class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(360px,0.85fr)]"
            >
                <section
                    class="overflow-hidden rounded-[20px] border border-[#e3e8ed] bg-white shadow-[0_6px_24px_rgba(31,47,68,0.035)]"
                >
                    <div
                        class="flex items-center justify-between border-b border-[#edf0f3] px-6 py-[19px] sm:px-8"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#edf2ff] text-[12px] font-bold text-[#2457d6]"
                                >01</span
                            >
                            <h2
                                class="text-[14px] font-semibold tracking-[-0.01em]"
                            >
                                Try a support ticket
                            </h2>
                        </div>
                        <span class="text-[11px] font-medium text-[#909aa7]"
                            >INPUT</span
                        >
                    </div>

                    <div class="px-6 py-6 sm:px-8 sm:py-7">
                        <label
                            for="ticket"
                            class="mb-2.5 block text-[12px] font-semibold text-[#536071]"
                            >What does the customer need help with?</label
                        >
                        <textarea
                            id="ticket"
                            v-model="ticket"
                            maxlength="2000"
                            rows="5"
                            placeholder="Paste a fictional customer support message here…"
                            class="w-full resize-y rounded-xl border border-[#dfe5ec] bg-[#fbfcfd] px-4 py-3.5 text-[14px] leading-6 text-[#253143] transition outline-none placeholder:text-[#a7b0bc] focus:border-[#8da9f8] focus:bg-white focus:ring-4 focus:ring-[#2457d6]/[0.07]"
                            @keydown.ctrl.enter.prevent="classifyTicket"
                            @keydown.meta.enter.prevent="classifyTicket"
                        ></textarea>
                        <div
                            class="mt-2 flex items-center justify-between text-[11px] text-[#929dab]"
                        >
                            <span
                                >Use fictional, non-sensitive ticket text
                                only.</span
                            >
                            <span>{{ ticket.length }} / 2,000</span>
                        </div>

                        <div class="mt-5">
                            <p
                                class="mb-2.5 text-[11px] font-semibold tracking-[0.02em] text-[#7f8b9a]"
                            >
                                NEED A STARTING POINT?
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="suggestion in suggestions"
                                    :key="suggestion"
                                    type="button"
                                    class="rounded-full border border-[#e6eaf0] bg-white px-3 py-[7px] text-[11px] font-medium text-[#687588] transition hover:border-[#c6d3f3] hover:bg-[#f6f8ff] hover:text-[#2457d6]"
                                    @click="useSuggestion(suggestion)"
                                >
                                    {{
                                        suggestion.length > 38
                                            ? `${suggestion.slice(0, 36)}…`
                                            : suggestion
                                    }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="error"
                            role="alert"
                            class="mt-5 rounded-xl border border-[#f2d6d3] bg-[#fff8f7] px-4 py-3 text-[13px] leading-5 text-[#a3443b]"
                        >
                            {{ error }}
                        </div>

                        <div
                            class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center"
                        >
                            <button
                                type="button"
                                :disabled="
                                    isLoading ||
                                    ticket.trim().length < 8 ||
                                    exampleCount === 0
                                "
                                class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-[#2457d6] px-5 text-[13px] font-semibold text-white shadow-[0_4px_10px_rgba(36,87,214,0.18)] transition hover:bg-[#1e4dc1] disabled:cursor-not-allowed disabled:opacity-50"
                                @click="classifyTicket"
                            >
                                <svg
                                    v-if="isLoading"
                                    class="h-4 w-4 animate-spin"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="9"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        opacity=".25"
                                    />
                                    <path
                                        d="M21 12a9 9 0 0 0-9-9"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <svg
                                    v-else
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M12 3.75v3m0 10.5v3m8.25-8.25h-3m-10.5 0h-3m14.09-5.84-2.12 2.12m-7.44 7.44-2.12 2.12m11.68 0-2.12-2.12m-7.44-7.44-2.12-2.12M15.5 12a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Z"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                {{
                                    isLoading
                                        ? 'Finding the closest example…'
                                        : 'Classify ticket'
                                }}
                                <span
                                    v-if="!isLoading"
                                    class="ml-1 rounded-md bg-white/15 px-1.5 py-0.5 text-[10px] font-medium"
                                    >Ctrl ↵</span
                                >
                            </button>
                            <p class="text-[11px] leading-5 text-[#929dab]">
                                TF-IDF first<span class="mx-1.5 text-[#c2c9d1]"
                                    >·</span
                                >LLM only below 24% similarity
                            </p>
                        </div>
                    </div>

                    <div
                        class="border-t border-[#edf0f3] bg-[#fafbfd] px-6 py-[18px] sm:px-8"
                    >
                        <div v-if="result" aria-live="polite">
                            <div
                                class="mb-4 flex flex-wrap items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="flex h-7 w-7 items-center justify-center rounded-full bg-[#e8f6ef] text-[#258258]"
                                    >
                                        <svg
                                            viewBox="0 0 20 20"
                                            fill="none"
                                            class="h-4 w-4"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="m5 10.3 3.1 3.1L15.5 6"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </span>
                                    <span
                                        class="text-[13px] font-semibold text-[#273547]"
                                        >Classification complete</span
                                    >
                                </div>
                                <span
                                    class="rounded-full bg-[#edf2ff] px-2.5 py-1 text-[10px] font-semibold tracking-[0.04em] text-[#4164b9] uppercase"
                                    >{{
                                        result.method === 'llm'
                                            ? 'LLM assist'
                                            : 'TF-IDF'
                                    }}</span
                                >
                            </div>

                            <div
                                class="grid gap-3 sm:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]"
                            >
                                <div
                                    class="rounded-xl border border-[#e5e9ee] bg-white p-4"
                                >
                                    <p
                                        class="text-[10px] font-bold tracking-[0.1em] text-[#929dab]"
                                    >
                                        PREDICTED LABEL
                                    </p>
                                    <div
                                        class="mt-2 flex items-center justify-between gap-3"
                                    >
                                        <span
                                            class="rounded-lg px-2.5 py-1.5 text-[13px] font-bold capitalize"
                                            :class="
                                                result.predicted === 'billing'
                                                    ? 'bg-[#fff4e8] text-[#a9661e]'
                                                    : result.predicted ===
                                                        'shipping'
                                                      ? 'bg-[#eaf4ff] text-[#3272b7]'
                                                      : 'bg-[#f1edff] text-[#7055b3]'
                                            "
                                            >{{ result.predicted }}</span
                                        >
                                        <span
                                            class="text-[11px] font-semibold text-[#647184]"
                                            >{{
                                                Math.round(result.score * 100)
                                            }}% match</span
                                        >
                                    </div>
                                    <div
                                        class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#edf0f4]"
                                    >
                                        <div
                                            class="h-full rounded-full bg-[#4b7bea] transition-all"
                                            :style="{
                                                width: `${Math.max(3, Math.min(100, result.score * 100))}%`,
                                            }"
                                        ></div>
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl border border-[#e5e9ee] bg-white p-4"
                                >
                                    <p
                                        class="text-[10px] font-bold tracking-[0.1em] text-[#929dab]"
                                    >
                                        CLOSEST LABELED EXAMPLE
                                        <span
                                            class="font-medium tracking-normal normal-case"
                                            >·
                                            {{
                                                result.nearest_example.label
                                            }}</span
                                        >
                                    </p>
                                    <p
                                        class="mt-2 text-[12px] leading-[1.65] text-[#586577]"
                                    >
                                        “{{ result.nearest_example.text }}”
                                    </p>
                                </div>
                            </div>
                            <p
                                v-if="result.fallback_reason"
                                class="mt-3 text-[11px] leading-5 text-[#8490a0]"
                            >
                                {{ result.fallback_reason }}
                            </p>
                        </div>
                        <div v-else class="flex items-center gap-3 py-1">
                            <span
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#eef2f7] text-[#7e8a9a]"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    class="h-4 w-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M12 8v4.5l3 1.75M20.25 12a8.25 8.25 0 1 1-16.5 0 8.25 8.25 0 0 1 16.5 0Z"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                            <p class="text-[12px] leading-5 text-[#8a95a3]">
                                Your prediction and nearest example will appear
                                here.
                            </p>
                        </div>
                    </div>
                </section>

                <aside class="space-y-5">
                    <section
                        class="overflow-hidden rounded-[20px] border border-[#e3e8ed] bg-white shadow-[0_6px_24px_rgba(31,47,68,0.035)]"
                    >
                        <div
                            class="flex items-center justify-between border-b border-[#edf0f3] px-5 py-[19px] sm:px-6"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#edf7f3] text-[12px] font-bold text-[#27845e]"
                                    >02</span
                                >
                                <h2
                                    class="text-[14px] font-semibold tracking-[-0.01em]"
                                >
                                    How the model thinks
                                </h2>
                            </div>
                            <span
                                class="text-[10px] font-semibold tracking-[0.06em] text-[#909aa7]"
                                >DECISION PATH</span
                            >
                        </div>
                        <div class="px-5 pt-5 pb-5 sm:px-6">
                            <div class="space-y-0">
                                <div class="flex gap-3.5 pb-4">
                                    <div class="flex flex-col items-center">
                                        <span
                                            class="flex h-7 w-7 items-center justify-center rounded-full bg-[#edf2ff] text-[11px] font-bold text-[#3765ce]"
                                            >1</span
                                        ><span
                                            class="mt-2 h-full w-px bg-[#e7ebf1]"
                                        ></span>
                                    </div>
                                    <div class="pb-2">
                                        <p
                                            class="text-[12px] font-semibold text-[#354255]"
                                        >
                                            Compare with 9 labeled examples
                                        </p>
                                        <p
                                            class="mt-1 text-[11px] leading-[1.65] text-[#8994a2]"
                                        >
                                            Tokenize the ticket and weight
                                            useful words with TF-IDF.
                                        </p>
                                    </div>
                                </div>
                                <div class="flex gap-3.5 pb-4">
                                    <div class="flex flex-col items-center">
                                        <span
                                            class="flex h-7 w-7 items-center justify-center rounded-full bg-[#edf7f3] text-[11px] font-bold text-[#27845e]"
                                            >2</span
                                        ><span
                                            class="mt-2 h-full w-px bg-[#e7ebf1]"
                                        ></span>
                                    </div>
                                    <div class="pb-2">
                                        <p
                                            class="text-[12px] font-semibold text-[#354255]"
                                        >
                                            Retrieve the nearest example
                                        </p>
                                        <p
                                            class="mt-1 text-[11px] leading-[1.65] text-[#8994a2]"
                                        >
                                            Cosine similarity ranks the closest
                                            example and its label.
                                        </p>
                                    </div>
                                </div>
                                <div class="flex gap-3.5">
                                    <div class="flex flex-col items-center">
                                        <span
                                            class="flex h-7 w-7 items-center justify-center rounded-full bg-[#fff4e8] text-[11px] font-bold text-[#b27324]"
                                            >3</span
                                        >
                                    </div>
                                    <div>
                                        <p
                                            class="text-[12px] font-semibold text-[#354255]"
                                        >
                                            Ask an LLM only if similarity &lt;
                                            24%
                                        </p>
                                        <p
                                            class="mt-1 text-[11px] leading-[1.65] text-[#8994a2]"
                                        >
                                            Optional Gemini fallback. If it is
                                            unavailable, keep the TF-IDF result.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="mt-5 flex items-start gap-2.5 rounded-xl bg-[#f7f9fc] px-3.5 py-3"
                            >
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="mt-0.5 h-4 w-4 shrink-0 text-[#738197]"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M10 6.5v3.75m0 2.75h.01M17.5 10a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <p
                                    class="text-[10px] leading-[1.65] text-[#7e8a9a]"
                                >
                                    Without an API key, an offline fake LLM
                                    keeps the demo running and the classifier
                                    safely falls back to its nearest example.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section
                        class="overflow-hidden rounded-[20px] border border-[#e3e8ed] bg-white shadow-[0_6px_24px_rgba(31,47,68,0.035)]"
                    >
                        <div
                            class="flex items-center justify-between border-b border-[#edf0f3] px-5 py-[17px] sm:px-6"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-[10px] bg-[#f3efff] text-[12px] font-bold text-[#7559bb]"
                                    >03</span
                                >
                                <h2
                                    class="text-[14px] font-semibold tracking-[-0.01em]"
                                >
                                    The example set
                                </h2>
                            </div>
                            <span class="text-[11px] font-medium text-[#909aa7]"
                                >{{ exampleCount }} EXAMPLES</span
                            >
                        </div>
                        <div class="divide-y divide-[#f0f2f5]">
                            <div
                                v-for="category in categories"
                                :key="category"
                                class="px-5 py-3.5 sm:px-6"
                            >
                                <div
                                    class="mb-2.5 flex items-center justify-between"
                                >
                                    <span
                                        class="flex items-center gap-2 text-[11px] font-bold capitalize"
                                        :class="
                                            category === 'billing'
                                                ? 'text-[#a9661e]'
                                                : category === 'shipping'
                                                  ? 'text-[#3272b7]'
                                                  : 'text-[#7055b3]'
                                        "
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="
                                                category === 'billing'
                                                    ? 'bg-[#e8ad62]'
                                                    : category === 'shipping'
                                                      ? 'bg-[#72a9df]'
                                                      : 'bg-[#a795df]'
                                            "
                                        />{{ category }}
                                    </span>
                                    <span class="text-[10px] text-[#a0a9b5]"
                                        >{{
                                            examples.filter(
                                                (example) =>
                                                    example.label === category,
                                            ).length
                                        }}
                                        shots</span
                                    >
                                </div>
                                <p
                                    v-for="example in examples.filter(
                                        (item) => item.label === category,
                                    )"
                                    :key="example.id"
                                    class="truncate py-[3px] text-[10px] leading-[1.5] text-[#7b8796]"
                                >
                                    {{ example.text }}
                                </p>
                                <p
                                    v-if="
                                        examples.filter(
                                            (example) =>
                                                example.label === category,
                                        ).length === 0
                                    "
                                    class="text-[10px] text-[#a0a9b5]"
                                >
                                    Run the demo seeder to add examples.
                                </p>
                            </div>
                        </div>
                        <div
                            class="border-t border-[#edf0f3] bg-[#fafbfd] px-5 py-3.5 sm:px-6"
                        >
                            <p class="text-[10px] leading-[1.7] text-[#929dab]">
                                Nine fictional examples are intentionally small:
                                a transparent way to explore retrieval-augmented
                                classification.
                            </p>
                        </div>
                    </section>
                </aside>
            </div>

            <footer
                class="mt-7 flex flex-col gap-2 text-[10px] leading-5 text-[#9aa3ae] sm:flex-row sm:items-center sm:justify-between"
            >
                <span
                    >Few Shot Lab <span class="mx-1.5 text-[#cbd0d7]">/</span> a
                    tiny, inspectable AI product demo</span
                >
                <span
                    >Fictional examples only · No real tickets or sensitive
                    data</span
                >
            </footer>
        </main>
    </div>
</template>
