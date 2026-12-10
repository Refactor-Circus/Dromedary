import { n as e } from "./api-CmknU2-9.js";
import { AtriumSelect as t, integrationData as n, useAtriumIntegration as r } from "@refactor-circus/atrium";
import { UAlert as i, UButton as a, UInput as o, USkeleton as s } from "@refactor-circus/atrium/ui";
import { Fragment as c, computed as l, createBlock as u, createCommentVNode as d, createElementBlock as f, createElementVNode as p, createVNode as m, defineComponent as h, isRef as g, normalizeClass as _, onBeforeUnmount as v, onMounted as y, openBlock as b, ref as x, renderSlot as S, shallowRef as C, toDisplayString as w, unref as T, useTemplateRef as E, watch as D } from "vue";
import { useI18n as O } from "vue-i18n";
// src/components/DromedaryChart.vue?vue&type=script&setup=true&lang.ts
var k = ["data-testid"], A = { class: "mb-3 flex min-w-0 flex-wrap items-center justify-between gap-2" }, j = {
	class: "font-medium",
	"data-testid": "dromedary-chart-title"
}, M = { class: "flex flex-wrap items-center gap-2" }, N = {
	key: 2,
	class: "mt-2 text-sm text-muted",
	"data-testid": "dromedary-chart-truncated"
}, P = "custom", F = /* @__PURE__ */ h({
	__name: "DromedaryChart",
	props: {
		chart: {},
		bare: { type: Boolean }
	},
	setup(h) {
		let F = h, { t: I } = O(), { client: L } = r("dromedary"), R = E("target"), z = C(null), B = C(null), V = x(!0), H = x(F.chart.range ?? ""), U = x(""), W = x(""), G = l(() => F.chart.range !== null && F.chart.range !== void 0), K = l(() => [...e.map((e) => ({
			value: e,
			label: I(`dromedary.range.${e}`)
		})), {
			value: P,
			label: I("dromedary.range.custom")
		}]), q = null, J = () => Promise.reject(/* @__PURE__ */ Error("Charts load nothing."));
		function Y() {
			return !G.value || H.value === F.chart.range ? {} : H.value === P ? U.value !== "" && W.value !== "" ? {
				from: U.value,
				to: W.value
			} : null : { range: H.value };
		}
		async function X(e = !1) {
			let t = Y();
			if (t !== null) {
				V.value = !0, B.value = null;
				try {
					let r = {
						...t,
						...e ? { fresh: !0 } : {}
					}, i = F.chart.result !== void 0 && Object.keys(r).length === 0 || !L ? F.chart : n(await L.GET("/charts/{chart}", { params: {
						path: { chart: F.chart.id },
						query: r
					} })).data;
					if (z.value = i, i.error) {
						B.value = i.error;
						return;
					}
					let [{ default: a }, { expressionInterpreter: o }] = await Promise.all([import("./embed-QZFuIpYF.js"), import("./vega-interpreter-Bk7PDhuU.js").then((e) => e.n)]);
					if (!R.value) return;
					q?.();
					let s = await a(R.value, {
						width: "container",
						...i.spec,
						data: { values: i.result?.rows ?? [] }
					}, {
						actions: !1,
						renderer: "svg",
						ast: !0,
						expr: o,
						loader: {
							load: J,
							sanitize: J,
							http: J,
							file: J
						}
					});
					q = () => s.finalize();
				} catch {
					B.value = I("dromedary.chart.failed");
				} finally {
					V.value = !1;
				}
			}
		}
		return y(() => void X()), D(() => F.chart.id, () => {
			H.value = F.chart.range ?? "", X();
		}), D([
			H,
			U,
			W
		], () => void X()), v(() => q?.()), (e, n) => {
			let r = t, l = o, v = a, y = i, x = s;
			return b(), f("div", {
				class: _(h.bare ? "flex h-full flex-col" : "rounded-lg bg-default p-4 ring ring-default sm:p-6"),
				"data-testid": `dromedary-chart-${h.chart.id}`
			}, [
				p("div", A, [p("h3", j, w(h.chart.title), 1), p("div", M, [
					T(G) ? (b(), f(c, { key: 0 }, [m(r, {
						modelValue: T(H),
						"onUpdate:modelValue": n[0] ||= (e) => g(H) ? H.value = e : null,
						items: T(K),
						size: "sm",
						class: "w-40",
						"aria-label": T(I)("dromedary.range.label"),
						"data-testid": "dromedary-chart-range"
					}, null, 8, [
						"modelValue",
						"items",
						"aria-label"
					]), T(H) === P ? (b(), f(c, { key: 0 }, [m(l, {
						modelValue: T(U),
						"onUpdate:modelValue": n[1] ||= (e) => g(U) ? U.value = e : null,
						type: "date",
						size: "sm",
						"aria-label": T(I)("dromedary.range.from"),
						"data-testid": "dromedary-chart-from"
					}, null, 8, ["modelValue", "aria-label"]), m(l, {
						modelValue: T(W),
						"onUpdate:modelValue": n[2] ||= (e) => g(W) ? W.value = e : null,
						type: "date",
						size: "sm",
						"aria-label": T(I)("dromedary.range.to"),
						"data-testid": "dromedary-chart-to"
					}, null, 8, ["modelValue", "aria-label"])], 64)) : d("", !0)], 64)) : d("", !0),
					m(v, {
						size: "sm",
						color: "neutral",
						variant: "ghost",
						icon: "i-lucide-refresh-cw",
						"aria-label": T(I)("dromedary.chart.refresh"),
						loading: T(V),
						"data-testid": "dromedary-chart-refresh",
						onClick: n[3] ||= (e) => X(!0)
					}, null, 8, ["aria-label", "loading"]),
					S(e.$slots, "actions")
				])]),
				T(B) ? (b(), u(y, {
					key: 0,
					color: "error",
					variant: "subtle",
					title: T(B),
					"data-testid": "dromedary-chart-failed"
				}, null, 8, ["title"])) : T(V) ? (b(), u(x, {
					key: 1,
					class: "h-48"
				})) : d("", !0),
				p("div", {
					ref_key: "target",
					ref: R,
					class: "w-full",
					"data-testid": "dromedary-chart-canvas"
				}, null, 512),
				T(z)?.result?.truncated ? (b(), f("p", N, w(T(I)("dromedary.chart.truncated")), 1)) : d("", !0)
			], 10, k);
		};
	}
});
export { F as t };
