import { n as e, r as t, s as n } from "./api-9hThodI7.js";
import { AtriumSelect as r, integrationData as i, useAtriumIntegration as a } from "@refactor-circus/atrium";
import { UAlert as o, UButton as s, UInput as c, USkeleton as l, UTable as u } from "@refactor-circus/atrium/ui";
import { Fragment as d, computed as f, createBlock as p, createCommentVNode as m, createElementBlock as h, createElementVNode as g, createVNode as _, defineComponent as v, isRef as y, normalizeClass as b, onBeforeUnmount as x, onMounted as S, openBlock as C, ref as w, renderSlot as T, shallowRef as E, toDisplayString as D, unref as O, useTemplateRef as ee, vShow as te, watch as k, withDirectives as ne } from "vue";
import { useI18n as re } from "vue-i18n";
// src/components/DromedaryChart.vue?vue&type=script&setup=true&lang.ts
var ie = ["data-testid"], ae = { class: "mb-3 flex min-w-0 flex-wrap items-center justify-between gap-2" }, A = {
	class: "font-medium",
	"data-testid": "dromedary-chart-title"
}, j = { class: "flex flex-wrap items-center gap-2" }, M = {
	key: 0,
	class: "text-4xl font-semibold tabular-nums",
	"data-testid": "dromedary-chart-figure"
}, N = {
	key: 1,
	class: "text-sm text-muted",
	"data-testid": "dromedary-chart-no-rows"
}, P = {
	key: 3,
	class: "mt-2 text-sm text-muted",
	"data-testid": "dromedary-chart-truncated"
}, F = "custom", I = /* @__PURE__ */ v({
	__name: "DromedaryChart",
	props: {
		chart: {},
		bare: { type: Boolean },
		table: { type: Boolean }
	},
	setup(v) {
		let I = v, { t: L } = re(), { client: R } = a("dromedary"), z = ee("target"), B = E(null), V = E(null), H = w(!0), U = w(I.chart.range ?? ""), W = w(""), G = w(""), K = f(() => I.chart.range !== null && I.chart.range !== void 0), q = f(() => I.table === !0 || n(I.chart)), J = f(() => B.value?.result?.columns ?? []), Y = f(() => B.value?.result?.rows ?? []), oe = f(() => J.value.map((e) => ({
			id: e,
			header: e,
			accessorFn: (n) => t(n[e])
		}))), X = f(() => J.value.length === 1 && Y.value.length === 1 ? Y.value[0][J.value[0]] : void 0), se = f(() => [...e.map((e) => ({
			value: e,
			label: L(`dromedary.range.${e}`)
		})), {
			value: F,
			label: L("dromedary.range.custom")
		}]), Z = null, Q = () => Promise.reject(/* @__PURE__ */ Error("Charts load nothing."));
		function ce() {
			return !K.value || U.value === I.chart.range ? {} : U.value === F ? W.value !== "" && G.value !== "" ? {
				from: W.value,
				to: G.value
			} : null : { range: U.value };
		}
		async function $(e = !1) {
			let t = ce();
			if (t !== null) {
				H.value = !0, V.value = null;
				try {
					let n = {
						...t,
						...e ? { fresh: !0 } : {}
					}, r = I.chart.result !== void 0 && Object.keys(n).length === 0 || !R ? I.chart : i(await R.GET("/charts/{chart}", { params: {
						path: { chart: I.chart.id },
						query: n
					} })).data;
					if (B.value = r, r.error) {
						V.value = r.error;
						return;
					}
					if (q.value) {
						Z?.(), Z = null;
						return;
					}
					let [{ default: a }, { expressionInterpreter: o }] = await Promise.all([import("./embed-QZFuIpYF.js"), import("./vega-interpreter-Bk7PDhuU.js").then((e) => e.n)]);
					if (!z.value) return;
					Z?.();
					let s = await a(z.value, {
						width: "container",
						...r.spec,
						data: { values: r.result?.rows ?? [] }
					}, {
						actions: !1,
						renderer: "svg",
						ast: !0,
						expr: o,
						loader: {
							load: Q,
							sanitize: Q,
							http: Q,
							file: Q
						}
					});
					Z = () => s.finalize();
				} catch {
					V.value = L("dromedary.chart.failed");
				} finally {
					H.value = !1;
				}
			}
		}
		return S(() => void $()), k(() => I.chart.id, () => {
			U.value = I.chart.range ?? "", $();
		}), k([
			U,
			W,
			G,
			q
		], () => void $()), x(() => Z?.()), (e, n) => {
			let i = r, a = c, f = s, x = o, S = l, w = u;
			return C(), h("div", {
				class: b(v.bare ? "flex h-full flex-col" : "rounded-lg bg-default p-4 ring ring-default sm:p-6"),
				"data-testid": `dromedary-chart-${v.chart.id}`
			}, [
				g("div", ae, [g("h3", A, D(v.chart.title), 1), g("div", j, [
					O(K) ? (C(), h(d, { key: 0 }, [_(i, {
						modelValue: O(U),
						"onUpdate:modelValue": n[0] ||= (e) => y(U) ? U.value = e : null,
						items: O(se),
						size: "sm",
						class: "w-40",
						"aria-label": O(L)("dromedary.range.label"),
						"data-testid": "dromedary-chart-range"
					}, null, 8, [
						"modelValue",
						"items",
						"aria-label"
					]), O(U) === F ? (C(), h(d, { key: 0 }, [_(a, {
						modelValue: O(W),
						"onUpdate:modelValue": n[1] ||= (e) => y(W) ? W.value = e : null,
						type: "date",
						size: "sm",
						"aria-label": O(L)("dromedary.range.from"),
						"data-testid": "dromedary-chart-from"
					}, null, 8, ["modelValue", "aria-label"]), _(a, {
						modelValue: O(G),
						"onUpdate:modelValue": n[2] ||= (e) => y(G) ? G.value = e : null,
						type: "date",
						size: "sm",
						"aria-label": O(L)("dromedary.range.to"),
						"data-testid": "dromedary-chart-to"
					}, null, 8, ["modelValue", "aria-label"])], 64)) : m("", !0)], 64)) : m("", !0),
					_(f, {
						size: "sm",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-refresh-cw",
						"aria-label": O(L)("dromedary.chart.refresh"),
						loading: O(H),
						"data-testid": "dromedary-chart-refresh",
						onClick: n[3] ||= (e) => $(!0)
					}, null, 8, ["aria-label", "loading"]),
					T(e.$slots, "actions")
				])]),
				O(V) ? (C(), p(x, {
					key: 0,
					color: "error",
					variant: "subtle",
					title: O(V),
					"data-testid": "dromedary-chart-failed"
				}, null, 8, ["title"])) : O(H) ? (C(), p(S, {
					key: 1,
					class: "h-48"
				})) : O(q) ? (C(), h(d, { key: 2 }, [O(X) === void 0 ? O(Y).length === 0 ? (C(), h("p", N, D(O(L)("dromedary.chart.no_rows")), 1)) : (C(), p(w, {
					key: 2,
					data: O(Y),
					columns: O(oe),
					sticky: "",
					class: "min-h-0 flex-1",
					"data-testid": "dromedary-chart-table"
				}, null, 8, ["data", "columns"])) : (C(), h("p", M, D(O(t)(O(X))), 1))], 64)) : m("", !0),
				ne(g("div", {
					ref_key: "target",
					ref: z,
					class: "w-full",
					"data-testid": "dromedary-chart-canvas"
				}, null, 512), [[te, !O(q)]]),
				O(B)?.result?.truncated ? (C(), h("p", P, D(O(L)("dromedary.chart.truncated")), 1)) : m("", !0)
			], 10, ie);
		};
	}
});
export { I as t };
