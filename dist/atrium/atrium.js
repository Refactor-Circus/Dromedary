import { t as e } from "./chunks/DromedaryChart-BC3JJsF-.js";
import { AtriumNoAccess as t, AtriumSelect as n, atriumStatus as r, defineAtriumModule as i, integrationData as a, useAtriumIntegration as o } from "@refactor-circus/atrium";
import { UAlert as s, UButton as c, UEmpty as l, UFormField as u, USkeleton as d } from "@refactor-circus/atrium/ui";
import { Fragment as f, computed as p, createBlock as m, createElementBlock as h, createElementVNode as g, createTextVNode as _, createVNode as v, defineComponent as y, isRef as b, onMounted as x, openBlock as S, ref as C, shallowRef as w, toDisplayString as T, unref as E, watch as D, withCtx as O } from "vue";
import { useI18n as k } from "vue-i18n";
// src/components/DromedaryChartSettings.vue?vue&type=script&setup=true&lang.ts
var A = {
	class: "space-y-3",
	"data-testid": "dromedary-chart-settings"
}, j = { class: "flex justify-end" }, M = /* @__PURE__ */ y({
	__name: "DromedaryChartSettings",
	props: {
		settings: {},
		defaults: {},
		errors: {},
		title: {}
	},
	emits: ["apply"],
	setup(e, { emit: t }) {
		let r = e, i = t, { t: y } = k(), { client: D } = o("dromedary"), M = w([]), N = C(!0), P = C(!1), F = C(typeof r.settings.chart == "string" ? r.settings.chart : ""), I = C(r.settings.display === "table" ? "table" : "auto"), L = p(() => M.value.map((e) => ({
			value: e.id,
			label: `${e.title} (${e.source})`
		}))), R = p(() => [{
			value: "auto",
			label: y("dromedary.settings.display_auto")
		}, {
			value: "table",
			label: y("dromedary.settings.display_table")
		}]);
		x(async () => {
			try {
				M.value = D ? a(await D.GET("/charts", { params: { query: { per_page: 100 } } })).data : [];
			} catch {
				P.value = !0;
			} finally {
				N.value = !1;
			}
		});
		function z() {
			let { display: e, ...t } = r.settings;
			i("apply", {
				...t,
				chart: F.value,
				...I.value === "table" ? { display: "table" } : {}
			});
		}
		return (t, r) => {
			let i = s, a = d, o = l, p = n, x = u, C = c;
			return S(), h("div", A, [E(P) ? (S(), m(i, {
				key: 0,
				color: "error",
				variant: "subtle",
				title: E(y)("dromedary.charts.load_failed"),
				"data-testid": "dromedary-chart-settings-failed"
			}, null, 8, ["title"])) : E(N) ? (S(), m(a, {
				key: 1,
				class: "h-10"
			})) : E(L).length === 0 ? (S(), m(o, {
				key: 2,
				icon: "i-lucide-bookmark",
				title: E(y)("dromedary.charts.empty"),
				description: E(y)("dromedary.charts.empty_description"),
				"data-testid": "dromedary-chart-settings-empty"
			}, null, 8, ["title", "description"])) : (S(), h(f, { key: 3 }, [
				v(x, {
					label: E(y)("dromedary.settings.chart"),
					name: "chart",
					error: e.errors?.chart?.[0]
				}, {
					default: O(() => [v(p, {
						modelValue: E(F),
						"onUpdate:modelValue": r[0] ||= (e) => b(F) ? F.value = e : null,
						items: E(L),
						blank: E(y)("dromedary.settings.choose"),
						class: "w-full",
						"data-testid": "dromedary-chart-settings-chart"
					}, null, 8, [
						"modelValue",
						"items",
						"blank"
					])]),
					_: 1
				}, 8, ["label", "error"]),
				v(x, {
					label: E(y)("dromedary.settings.display"),
					name: "display"
				}, {
					default: O(() => [v(p, {
						modelValue: E(I),
						"onUpdate:modelValue": r[1] ||= (e) => b(I) ? I.value = e : null,
						items: E(R),
						class: "w-full",
						"data-testid": "dromedary-chart-settings-display"
					}, null, 8, ["modelValue", "items"])]),
					_: 1
				}, 8, ["label"]),
				g("div", j, [v(C, {
					disabled: E(F) === "",
					"data-testid": "dromedary-chart-settings-apply",
					onClick: z
				}, {
					default: O(() => [_(T(E(y)("dromedary.settings.apply")), 1)]),
					_: 1
				}, 8, ["disabled"])])
			], 64))]);
		};
	}
}), N = {
	class: "h-full",
	"data-testid": "dromedary-chart-widget"
}, P = /* @__PURE__ */ y({
	__name: "DromedaryChartWidget",
	props: {
		data: {},
		settings: {}
	},
	setup(n) {
		let i = n, { t: c } = k(), { client: u } = o("dromedary"), f = w(null), g = C("loading"), _ = p(() => typeof i.settings?.chart == "string" ? i.settings.chart : "");
		async function v() {
			if (_.value === "") g.value = "empty";
			else if (!u) g.value = "failed";
			else {
				g.value = "loading";
				try {
					f.value = a(await u.GET("/charts/{chart}", { params: { path: { chart: _.value } } })).data, g.value = "ready";
				} catch (e) {
					let t = r(e);
					g.value = t === 403 ? "forbidden" : t === 404 ? "gone" : "failed";
				}
			}
		}
		return x(() => void v()), D(_, () => void v()), (r, i) => {
			let a = d, o = l, u = t, p = s;
			return S(), h("div", N, [E(g) === "loading" ? (S(), m(a, {
				key: 0,
				class: "h-full min-h-24"
			})) : E(g) === "ready" && E(f) ? (S(), m(e, {
				key: 1,
				chart: E(f),
				table: n.settings?.display === "table",
				bare: ""
			}, null, 8, ["chart", "table"])) : E(g) === "empty" ? (S(), m(o, {
				key: 2,
				icon: "i-lucide-chart-column",
				title: E(c)("dromedary.widget.empty"),
				description: E(c)("dromedary.widget.empty_description"),
				actions: [{
					label: E(c)("dromedary.widget.browse"),
					to: "/dromedary/charts",
					color: "neutral",
					variant: "subtle"
				}],
				"data-testid": "dromedary-chart-widget-empty"
			}, null, 8, [
				"title",
				"description",
				"actions"
			])) : E(g) === "forbidden" ? (S(), m(u, {
				key: 3,
				compact: "",
				"data-testid": "dromedary-chart-widget-forbidden"
			})) : E(g) === "gone" ? (S(), m(p, {
				key: 4,
				color: "warning",
				variant: "subtle",
				title: E(c)("dromedary.widget.gone"),
				"data-testid": "dromedary-chart-widget-gone"
			}, null, 8, ["title"])) : (S(), m(p, {
				key: 5,
				color: "error",
				variant: "subtle",
				title: E(c)("dromedary.chart.failed"),
				"data-testid": "dromedary-chart-widget-failed"
			}, null, 8, ["title"]))]);
		};
	}
}), F = { dromedary: {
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
		tokens: "{input} in, {output} out",
		save_result: "Save result"
	},
	chart: {
		failed: "The chart could not be drawn.",
		save: "Save",
		saved: "Saved",
		add: "Add to dashboard",
		refresh: "Run the query again",
		truncated: "Showing the first rows only.",
		no_rows: "No rows.",
		rename: "Rename",
		rename_save: "Save the name",
		rename_cancel: "Cancel"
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
		empty_description: "Edit the dashboard and open this widget's settings to choose one, or add one from an answer.",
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
	},
	settings: {
		chart: "Chart",
		choose: "Choose a saved chart",
		display: "Show as",
		display_auto: "The chart",
		display_table: "A table, or one figure",
		apply: "Apply"
	}
} }, I = [
	{
		path: "/dromedary/conversations/:conversation",
		name: "dromedary-conversations-conversation",
		component: () => import("./chunks/_conversation_-CJeIDObO.js")
	},
	{
		path: "/dromedary/conversations",
		name: "dromedary-conversations",
		component: () => import("./chunks/conversations-DA1ZLuO5.js")
	},
	{
		path: "/dromedary/knowledge/:source",
		name: "dromedary-knowledge-source",
		component: () => import("./chunks/_source_-B0Q0LqB5.js")
	},
	{
		path: "/dromedary/knowledge",
		name: "dromedary-knowledge",
		component: () => import("./chunks/knowledge-BXQvJUKM.js")
	},
	{
		path: "/dromedary/charts",
		name: "dromedary-charts",
		component: () => import("./chunks/charts-Dq--ZvTg.js")
	}
], L = {
	"dromedary.conversations": "dromedary-conversations",
	"dromedary.conversation": "dromedary-conversations-conversation",
	"dromedary.sources": "dromedary-knowledge",
	"dromedary.knowledge": "dromedary-knowledge-source",
	"dromedary.charts": "dromedary-charts"
};
function R(e) {
	let t = e.widgetSettings;
	return typeof t == "function" && (t.call(e, "dromedary.chart", M), !0);
}
var z = i({
	key: "dromedary",
	routes: I,
	screens: L,
	widgets: { "dromedary.chart": P },
	messages: { en: F },
	setup({ atrium: e }) {
		R(e);
	}
});
export { z as default, R as registerChartSettings, L as screens };
