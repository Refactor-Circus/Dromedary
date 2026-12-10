import { t as e } from "./chunks/DromedaryChart-B0BSbDmN.js";
import { AtriumNoAccess as t, atriumStatus as n, defineAtriumModule as r, integrationData as i, useAtriumIntegration as a } from "@refactor-circus/atrium";
import { UAlert as o, UEmpty as s, USkeleton as c } from "@refactor-circus/atrium/ui";
import { computed as l, createBlock as u, createElementBlock as d, defineComponent as f, onMounted as p, openBlock as m, ref as h, shallowRef as g, unref as _, watch as v } from "vue";
import { useI18n as y } from "vue-i18n";
// src/components/DromedaryChartWidget.vue?vue&type=script&setup=true&lang.ts
var b = {
	class: "h-full",
	"data-testid": "dromedary-chart-widget"
}, x = /* @__PURE__ */ f({
	__name: "DromedaryChartWidget",
	props: {
		data: {},
		settings: {}
	},
	setup(r) {
		let f = r, { t: x } = y(), { client: S } = a("dromedary"), C = g(null), w = h("loading"), T = l(() => typeof f.settings?.chart == "string" ? f.settings.chart : "");
		async function E() {
			if (T.value === "") w.value = "empty";
			else if (!S) w.value = "failed";
			else {
				w.value = "loading";
				try {
					C.value = i(await S.GET("/charts/{chart}", { params: { path: { chart: T.value } } })).data, w.value = "ready";
				} catch (e) {
					let t = n(e);
					w.value = t === 403 ? "forbidden" : t === 404 ? "gone" : "failed";
				}
			}
		}
		return p(() => void E()), v(T, () => void E()), (n, r) => {
			let i = c, a = s, l = t, f = o;
			return m(), d("div", b, [_(w) === "loading" ? (m(), u(i, {
				key: 0,
				class: "h-full min-h-24"
			})) : _(w) === "ready" && _(C) ? (m(), u(e, {
				key: 1,
				chart: _(C),
				bare: ""
			}, null, 8, ["chart"])) : _(w) === "empty" ? (m(), u(a, {
				key: 2,
				icon: "i-lucide-chart-column",
				title: _(x)("dromedary.widget.empty"),
				description: _(x)("dromedary.widget.empty_description"),
				actions: [{
					label: _(x)("dromedary.widget.browse"),
					to: "/dromedary/charts",
					color: "neutral",
					variant: "subtle"
				}],
				"data-testid": "dromedary-chart-widget-empty"
			}, null, 8, [
				"title",
				"description",
				"actions"
			])) : _(w) === "forbidden" ? (m(), u(l, {
				key: 3,
				compact: "",
				"data-testid": "dromedary-chart-widget-forbidden"
			})) : _(w) === "gone" ? (m(), u(f, {
				key: 4,
				color: "warning",
				variant: "subtle",
				title: _(x)("dromedary.widget.gone"),
				"data-testid": "dromedary-chart-widget-gone"
			}, null, 8, ["title"])) : (m(), u(f, {
				key: 5,
				color: "error",
				variant: "subtle",
				title: _(x)("dromedary.chart.failed"),
				"data-testid": "dromedary-chart-widget-failed"
			}, null, 8, ["title"]))]);
		};
	}
}), S = { dromedary: {
	title: "Ask your data",
	back: "Back",
	ask: {
		source: "Source",
		source_placeholder: "Choose a source",
		question: "Question",
		placeholder: "Which product line grew fastest last quarter?",
		submit: "Ask",
		failed: "The question could not be asked.",
		forbidden: "You may not ask questions about this source.",
		too_many: "Too many questions; wait a minute and ask again.",
		no_sources: "No data source is available to you. An administrator lists them in the dromedary.sources config."
	},
	conversations: {
		title: "Conversations",
		empty: "No questions yet",
		empty_description: "Ask one above; the answer and how it was reached stay here.",
		open: "Open",
		load_failed: "The conversations could not be loaded.",
		more: "More"
	},
	conversation: {
		title: "Conversation",
		not_found: "Conversation not found",
		not_found_description: "It may have been deleted, or it is not one of yours.",
		load_failed: "The conversation could not be loaded.",
		delete: "Delete",
		delete_failed: "The conversation could not be deleted."
	},
	answer: {
		status: {
			pending: "Waiting",
			running: "Analysing",
			answered: "Answered",
			failed: "Failed",
			cancelled: "Cancelled"
		},
		working: "The analyst is working on it.",
		steps: "How it got there ({count} steps)",
		rows: "{count} rows",
		cancel: "Cancel",
		verify: "Mark correct",
		verified: "Marked correct",
		action_failed: "That did not work.",
		tokens: "{input} in, {output} out"
	},
	chart: {
		failed: "The chart could not be drawn.",
		save: "Save",
		saved: "Saved",
		add: "Add to dashboard",
		refresh: "Run the query again",
		truncated: "Showing the first rows only."
	},
	knowledge: {
		title: "Knowledge",
		sources: "What the analyst has been taught",
		manage: "Manage",
		load_failed: "The knowledge could not be loaded.",
		definitions: "Definitions",
		definitions_hint: "What the business means by a term.",
		queries: "Verified queries",
		queries_hint: "Questions with the query known to answer them.",
		notes: "Table notes",
		notes_hint: "What a table holds, what misleads, how it joins.",
		term: "Term",
		meaning: "Meaning",
		query: "Query",
		question: "Question",
		table: "Table",
		note: "Note",
		add: "Add",
		delete: "Delete",
		empty: "Nothing yet.",
		save_failed: "That could not be saved."
	},
	charts: {
		title: "Saved charts",
		empty: "No saved charts yet",
		empty_description: "Save a chart from an answer to keep it and place it on a dashboard.",
		load_failed: "The saved charts could not be loaded."
	},
	add: {
		title: "Add to dashboard",
		dashboard: "Dashboard",
		new: "New dashboard…",
		name: "Name",
		submit: "Add",
		done: "Added. Open the dashboard to arrange it.",
		failed: "The chart could not be added.",
		hint: "The chart is saved, and everyone who may query its source can see it on the dashboard."
	},
	widget: {
		empty: "No chart chosen",
		empty_description: "Add one from an answer, or from your saved charts.",
		browse: "Saved charts",
		gone: "This chart is no longer saved."
	},
	range: {
		label: "Period",
		from: "From",
		to: "To",
		custom: "Custom dates",
		today: "Today",
		yesterday: "Yesterday",
		last_7_days: "Last 7 days",
		last_30_days: "Last 30 days",
		last_90_days: "Last 90 days",
		last_12_months: "Last 12 months",
		this_month: "This month",
		last_month: "Last month",
		this_year: "This year",
		all_time: "All time"
	}
} }, C = [
	{
		path: "/dromedary/conversations/:conversation",
		name: "dromedary-conversations-conversation",
		component: () => import("./chunks/_conversation_-CoHyekJS.js")
	},
	{
		path: "/dromedary/conversations",
		name: "dromedary-conversations",
		component: () => import("./chunks/conversations-D4giEdyU.js")
	},
	{
		path: "/dromedary/knowledge/:source",
		name: "dromedary-knowledge-source",
		component: () => import("./chunks/_source_-DHab_LnB.js")
	},
	{
		path: "/dromedary/knowledge",
		name: "dromedary-knowledge",
		component: () => import("./chunks/knowledge-BXQvJUKM.js")
	},
	{
		path: "/dromedary/charts",
		name: "dromedary-charts",
		component: () => import("./chunks/charts-CLUm-gOG.js")
	}
], w = {
	"dromedary.conversations": "dromedary-conversations",
	"dromedary.conversation": "dromedary-conversations-conversation",
	"dromedary.sources": "dromedary-knowledge",
	"dromedary.knowledge": "dromedary-knowledge-source",
	"dromedary.charts": "dromedary-charts"
}, T = r({
	key: "dromedary",
	routes: C,
	screens: w,
	widgets: { "dromedary.chart": x },
	messages: { en: S }
});
export { T as default, w as screens };
