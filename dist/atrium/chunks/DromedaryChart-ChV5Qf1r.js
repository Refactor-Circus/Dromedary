import { integrationData as e, useAtriumIntegration as t } from "@refactor-circus/atrium";
import { UAlert as n, UCard as r, USkeleton as i } from "@refactor-circus/atrium/ui";
import { createBlock as a, createCommentVNode as o, createElementBlock as s, createElementVNode as c, defineComponent as l, onBeforeUnmount as u, onMounted as d, openBlock as f, ref as p, renderSlot as m, shallowRef as h, toDisplayString as g, unref as _, useTemplateRef as v, watch as y, withCtx as b } from "vue";
import { useI18n as x } from "vue-i18n";
// src/components/DromedaryChart.vue?vue&type=script&setup=true&lang.ts
var S = { class: "flex min-w-0 flex-wrap items-center justify-between gap-2" }, C = {
	class: "font-medium",
	"data-testid": "dromedary-chart-title"
}, w = {
	key: 2,
	class: "mt-2 text-sm text-muted",
	"data-testid": "dromedary-chart-truncated"
}, T = /* @__PURE__ */ l({
	__name: "DromedaryChart",
	props: { chart: {} },
	setup(l) {
		let T = l, { t: E } = x(), { client: D } = t("dromedary"), O = v("target"), k = h(null), A = h(null), j = p(!0), M = null, N = () => Promise.reject(/* @__PURE__ */ Error("Charts load nothing."));
		async function P() {
			j.value = !0, A.value = null;
			try {
				let t = T.chart.result !== void 0 || !D ? T.chart : e(await D.GET("/charts/{chart}", { params: { path: { chart: T.chart.id } } })).data;
				if (k.value = t, t.error) {
					A.value = t.error;
					return;
				}
				let [{ default: n }, { expressionInterpreter: r }] = await Promise.all([import("./embed-QZFuIpYF.js"), import("./vega-interpreter-Bk7PDhuU.js").then((e) => e.n)]);
				if (!O.value) return;
				M?.();
				let i = await n(O.value, {
					width: "container",
					...t.spec,
					data: { values: t.result?.rows ?? [] }
				}, {
					actions: !1,
					renderer: "svg",
					ast: !0,
					expr: r,
					loader: {
						load: N,
						sanitize: N,
						http: N,
						file: N
					}
				});
				M = () => i.finalize();
			} catch {
				A.value = E("dromedary.chart.failed");
			} finally {
				j.value = !1;
			}
		}
		return d(() => void P()), y(() => T.chart.id, () => void P()), u(() => M?.()), (e, t) => {
			let u = n, d = i, p = r;
			return f(), a(p, { "data-testid": `dromedary-chart-${l.chart.id}` }, {
				header: b(() => [c("div", S, [c("h3", C, g(l.chart.title), 1), m(e.$slots, "actions")])]),
				default: b(() => [
					_(A) ? (f(), a(u, {
						key: 0,
						color: "error",
						variant: "subtle",
						title: _(A),
						"data-testid": "dromedary-chart-failed"
					}, null, 8, ["title"])) : _(j) ? (f(), a(d, {
						key: 1,
						class: "h-48"
					})) : o("", !0),
					c("div", {
						ref_key: "target",
						ref: O,
						class: "w-full",
						"data-testid": "dromedary-chart-canvas"
					}, null, 512),
					_(k)?.result?.truncated ? (f(), s("p", w, g(_(E)("dromedary.chart.truncated")), 1)) : o("", !0)
				]),
				_: 3
			}, 8, ["data-testid"]);
		};
	}
});
export { T as t };
