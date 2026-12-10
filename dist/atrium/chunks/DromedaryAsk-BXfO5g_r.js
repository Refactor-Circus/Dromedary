import { i as e } from "./api-CmknU2-9.js";
import { AtriumSelect as t, atriumStatus as n, integrationData as r, useAtriumIntegration as i } from "@refactor-circus/atrium";
import { UAlert as a, UButton as o, UCard as s, UForm as c, UFormField as l, UTextarea as u } from "@refactor-circus/atrium/ui";
import { computed as d, createBlock as f, createCommentVNode as p, createTextVNode as m, createVNode as h, defineComponent as g, onMounted as _, openBlock as v, reactive as y, ref as b, shallowRef as x, toDisplayString as S, unref as C, withCtx as w } from "vue";
import { useI18n as T } from "vue-i18n";
// src/components/DromedaryAsk.vue
var E = /* @__PURE__ */ g({
	__name: "DromedaryAsk",
	props: {
		source: {},
		conversation: {}
	},
	emits: ["asked"],
	setup(g, { emit: E }) {
		let D = g, O = E, { t: k } = T(), { client: A } = i("dromedary"), j = x([]), M = b(D.source !== void 0), N = y({
			source: D.source ?? "",
			question: ""
		}), P = x(null), F = b(!1), I = d(() => j.value.map((e) => ({
			value: e.key,
			label: e.label
		}))), L = d(() => n(P.value)), R = d(() => P.value === null ? null : L.value === 403 ? k("dromedary.ask.forbidden") : L.value === 429 ? k("dromedary.ask.too_many") : e(P.value) ?? k("dromedary.ask.failed"));
		_(async () => {
			if (D.source === void 0) try {
				j.value = A ? r(await A.GET("/sources")).data : [], j.value.length === 1 && (N.source = j.value[0].key);
			} catch {} finally {
				M.value = !0;
			}
		});
		async function z() {
			if (A && N.source !== "" && N.question.trim() !== "") {
				F.value = !0, P.value = null;
				try {
					let e = r(await A.POST("/conversations", { body: {
						source: N.source,
						question: N.question,
						...D.conversation === void 0 ? {} : { conversation: D.conversation }
					} })).data;
					N.question = "", O("asked", e);
				} catch (e) {
					P.value = e;
				} finally {
					F.value = !1;
				}
			}
		}
		return (e, n) => {
			let r = a, i = t, d = l, g = u, _ = o, y = c, b = s;
			return v(), f(b, { "data-testid": "dromedary-ask" }, {
				default: w(() => [C(R) ? (v(), f(r, {
					key: 0,
					color: "error",
					variant: "subtle",
					title: C(R),
					class: "mb-3",
					"data-testid": "dromedary-ask-error"
				}, null, 8, ["title"])) : p("", !0), C(M) && D.source === void 0 && C(I).length === 0 ? (v(), f(r, {
					key: 1,
					color: "neutral",
					variant: "subtle",
					icon: "i-lucide-database",
					title: C(k)("dromedary.ask.no_sources"),
					"data-testid": "dromedary-ask-no-sources"
				}, null, 8, ["title"])) : (v(), f(y, {
					key: 2,
					state: C(N),
					class: "flex flex-wrap items-end gap-3",
					"data-testid": "dromedary-ask-form",
					onSubmit: z
				}, {
					default: w(() => [
						D.source === void 0 ? (v(), f(d, {
							key: 0,
							label: C(k)("dromedary.ask.source"),
							name: "source",
							class: "w-56"
						}, {
							default: w(() => [h(i, {
								modelValue: C(N).source,
								"onUpdate:modelValue": n[0] ||= (e) => C(N).source = e,
								items: C(I),
								blank: C(k)("dromedary.ask.source_placeholder"),
								class: "w-full",
								"data-testid": "dromedary-ask-source"
							}, null, 8, [
								"modelValue",
								"items",
								"blank"
							])]),
							_: 1
						}, 8, ["label"])) : p("", !0),
						h(d, {
							label: C(k)("dromedary.ask.question"),
							name: "question",
							class: "min-w-64 flex-1"
						}, {
							default: w(() => [h(g, {
								modelValue: C(N).question,
								"onUpdate:modelValue": n[1] ||= (e) => C(N).question = e,
								rows: 2,
								autoresize: "",
								placeholder: C(k)("dromedary.ask.placeholder"),
								class: "w-full",
								"data-testid": "dromedary-ask-question"
							}, null, 8, ["modelValue", "placeholder"])]),
							_: 1
						}, 8, ["label"]),
						h(_, {
							type: "submit",
							icon: "i-lucide-send",
							loading: C(F),
							disabled: C(N).source === "" || C(N).question.trim() === "",
							"data-testid": "dromedary-ask-submit"
						}, {
							default: w(() => [m(S(C(k)("dromedary.ask.submit")), 1)]),
							_: 1
						}, 8, ["loading", "disabled"])
					]),
					_: 1
				}, 8, ["state"]))]),
				_: 1
			});
		};
	}
});
export { E as t };
