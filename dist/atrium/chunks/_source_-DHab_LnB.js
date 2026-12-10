import { r as e } from "./api-CmknU2-9.js";
import { AtriumIntegrationScreen as t, AtriumNoAccess as n, atriumStatus as r, integrationData as i, useAtriumIntegration as a, useHead as o } from "@refactor-circus/atrium";
import { UAlert as ee, UButton as te, UCard as ne, UDashboardNavbar as re, UDashboardPanel as ie, UForm as ae, UFormField as oe, UInput as se, USkeleton as ce } from "@refactor-circus/atrium/ui";
import { Fragment as s, computed as c, createBlock as l, createCommentVNode as u, createElementBlock as d, createElementVNode as f, createTextVNode as p, createVNode as m, defineComponent as h, openBlock as g, reactive as _, ref as v, renderList as y, shallowRef as b, toDisplayString as x, unref as S, watch as C, withCtx as w } from "vue";
import { useI18n as T } from "vue-i18n";
import { useRoute as E } from "vue-router";
// src/pages/knowledge/[source].vue?vue&type=script&setup=true&lang.ts
var le = {
	key: 3,
	class: "space-y-4",
	"data-testid": "dromedary-knowledge"
}, ue = { class: "font-medium" }, D = { class: "text-sm text-muted" }, de = {
	key: 0,
	class: "text-sm text-muted",
	"data-testid": "dromedary-definitions-empty"
}, fe = ["data-testid"], pe = { class: "min-w-0" }, me = { class: "font-medium" }, he = { class: "text-sm" }, ge = {
	key: 0,
	class: "mt-1 overflow-x-auto text-xs"
}, O = { class: "font-medium" }, k = { class: "text-sm text-muted" }, A = {
	key: 0,
	class: "text-sm text-muted",
	"data-testid": "dromedary-queries-empty"
}, j = ["data-testid"], M = { class: "min-w-0" }, N = { class: "font-medium" }, P = { class: "mt-1 overflow-x-auto text-xs" }, F = { class: "font-medium" }, I = { class: "text-sm text-muted" }, L = {
	key: 0,
	class: "text-sm text-muted",
	"data-testid": "dromedary-notes-empty"
}, _e = ["data-testid"], ve = { class: "min-w-0" }, ye = { class: "font-medium font-mono" }, be = { class: "text-sm" }, R = /* @__PURE__ */ h({
	__name: "[source]",
	setup(h) {
		let R = E(), { t: z } = T(), { client: B } = a("dromedary"), V = c(() => String(R.params.source)), H = b([]), U = b([]), W = b([]), G = b(null), K = b(null), q = v(!0), J = _({
			term: "",
			meaning: "",
			query: ""
		}), Y = _({
			question: "",
			query: ""
		}), X = _({
			table: "",
			note: ""
		}), Z = c(() => e(K.value)), xe = c(() => K.value !== null && Object.keys(Z.value).length === 0);
		o({ title: () => `${z("dromedary.knowledge.title")}: ${V.value}` });
		async function Q() {
			if (B) {
				q.value = !0, G.value = null;
				try {
					let e = { source: V.value }, [t, n, r] = await Promise.all([
						B.GET("/sources/{source}/definitions", { params: {
							path: e,
							query: { per_page: 100 }
						} }),
						B.GET("/sources/{source}/verified-queries", { params: {
							path: e,
							query: { per_page: 100 }
						} }),
						B.GET("/sources/{source}/table-notes", { params: {
							path: e,
							query: { per_page: 100 }
						} })
					]);
					H.value = i(t).data, U.value = i(n).data, W.value = i(r).data;
				} catch (e) {
					G.value = e;
				} finally {
					q.value = !1;
				}
			}
		}
		async function $(e) {
			K.value = null;
			try {
				await e(), await Q();
			} catch (e) {
				K.value = e;
			}
		}
		let Se = () => $(async () => {
			i(await B.POST("/sources/{source}/definitions", {
				params: { path: { source: V.value } },
				body: {
					term: J.term,
					meaning: J.meaning,
					...J.query === "" ? {} : { query: J.query }
				}
			})), Object.assign(J, {
				term: "",
				meaning: "",
				query: ""
			});
		}), Ce = () => $(async () => {
			i(await B.POST("/sources/{source}/verified-queries", {
				params: { path: { source: V.value } },
				body: {
					question: Y.question,
					query: Y.query
				}
			})), Object.assign(Y, {
				question: "",
				query: ""
			});
		}), we = () => $(async () => {
			i(await B.POST("/sources/{source}/table-notes", {
				params: { path: { source: V.value } },
				body: {
					table: X.table,
					note: X.note
				}
			})), Object.assign(X, {
				table: "",
				note: ""
			});
		}), Te = (e) => $(async () => {
			i(await B.DELETE("/definitions/{definition}", { params: { path: { definition: e } } }));
		}), Ee = (e) => $(async () => {
			i(await B.DELETE("/verified-queries/{verifiedQuery}", { params: { path: { verifiedQuery: e } } }));
		}), De = (e) => $(async () => {
			i(await B.DELETE("/table-notes/{tableNote}", { params: { path: { tableNote: e } } }));
		});
		return C(V, () => void Q(), { immediate: !0 }), (e, i) => {
			let a = te, o = re, c = n, h = ee, _ = ce, v = se, b = oe, C = ae, T = ne, E = t, R = ie;
			return g(), l(R, null, {
				header: w(() => [m(o, { title: `${S(z)("dromedary.knowledge.title")}: ${S(V)}` }, {
					leading: w(() => [m(a, {
						to: "/dromedary/knowledge",
						icon: "i-lucide-arrow-left",
						color: "neutral",
						variant: "ghost",
						"aria-label": S(z)("dromedary.back")
					}, null, 8, ["aria-label"])]),
					_: 1
				}, 8, ["title"])]),
				body: w(() => [m(E, {
					"screen-key": "dromedary.knowledge",
					record: S(V)
				}, {
					default: w(() => [("atriumStatus" in e ? e.atriumStatus : S(r))(S(G)) === 403 ? (g(), l(c, { key: 0 })) : S(G) ? (g(), l(h, {
						key: 1,
						color: "error",
						title: S(z)("dromedary.knowledge.load_failed"),
						"data-testid": "dromedary-knowledge-failed"
					}, null, 8, ["title"])) : S(q) && S(H).length + S(U).length + S(W).length === 0 ? (g(), l(_, {
						key: 2,
						class: "h-40"
					})) : (g(), d("div", le, [
						("atriumStatus" in e ? e.atriumStatus : S(r))(S(K)) === 403 ? (g(), l(c, {
							key: 0,
							compact: ""
						})) : S(xe) ? (g(), l(h, {
							key: 1,
							color: "error",
							variant: "subtle",
							title: S(z)("dromedary.knowledge.save_failed"),
							"data-testid": "dromedary-knowledge-save-failed"
						}, null, 8, ["title"])) : u("", !0),
						m(T, { "data-testid": "dromedary-definitions" }, {
							header: w(() => [f("h2", ue, x(S(z)("dromedary.knowledge.definitions")), 1), f("p", D, x(S(z)("dromedary.knowledge.definitions_hint")), 1)]),
							default: w(() => [
								S(H).length === 0 ? (g(), d("p", de, x(S(z)("dromedary.knowledge.empty")), 1)) : u("", !0),
								(g(!0), d(s, null, y(S(H), (e) => (g(), d("div", {
									key: e.id,
									class: "flex items-start justify-between gap-3 border-b border-default py-2 last:border-0",
									"data-testid": `dromedary-definition-${e.id}`
								}, [f("div", pe, [
									f("p", me, x(e.term), 1),
									f("p", he, x(e.meaning), 1),
									e.query ? (g(), d("pre", ge, x(e.query), 1)) : u("", !0)
								]), m(a, {
									icon: "i-lucide-trash-2",
									color: "neutral",
									variant: "ghost",
									size: "sm",
									"aria-label": S(z)("dromedary.knowledge.delete"),
									"data-testid": "dromedary-definition-delete",
									onClick: (t) => Te(e.id)
								}, null, 8, ["aria-label", "onClick"])], 8, fe))), 128)),
								m(C, {
									state: S(J),
									class: "mt-3 flex flex-wrap items-start gap-3",
									"data-testid": "dromedary-definition-form",
									onSubmit: Se
								}, {
									default: w(() => [
										m(b, {
											label: S(z)("dromedary.knowledge.term"),
											name: "term",
											error: S(Z).term?.[0],
											class: "w-48"
										}, {
											default: w(() => [m(v, {
												modelValue: S(J).term,
												"onUpdate:modelValue": i[0] ||= (e) => S(J).term = e,
												required: "",
												class: "w-full",
												"data-testid": "dromedary-definition-term"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(b, {
											label: S(z)("dromedary.knowledge.meaning"),
											name: "meaning",
											error: S(Z).meaning?.[0],
											class: "min-w-56 flex-1"
										}, {
											default: w(() => [m(v, {
												modelValue: S(J).meaning,
												"onUpdate:modelValue": i[1] ||= (e) => S(J).meaning = e,
												required: "",
												class: "w-full",
												"data-testid": "dromedary-definition-meaning"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(b, {
											label: S(z)("dromedary.knowledge.query"),
											name: "query",
											error: S(Z).query?.[0],
											class: "min-w-56 flex-1"
										}, {
											default: w(() => [m(v, {
												modelValue: S(J).query,
												"onUpdate:modelValue": i[2] ||= (e) => S(J).query = e,
												class: "w-full font-mono",
												"data-testid": "dromedary-definition-query"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(a, {
											type: "submit",
											icon: "i-lucide-plus",
											class: "mt-field-label",
											"data-testid": "dromedary-definition-add"
										}, {
											default: w(() => [p(x(S(z)("dromedary.knowledge.add")), 1)]),
											_: 1
										})
									]),
									_: 1
								}, 8, ["state"])
							]),
							_: 1
						}),
						m(T, { "data-testid": "dromedary-queries" }, {
							header: w(() => [f("h2", O, x(S(z)("dromedary.knowledge.queries")), 1), f("p", k, x(S(z)("dromedary.knowledge.queries_hint")), 1)]),
							default: w(() => [
								S(U).length === 0 ? (g(), d("p", A, x(S(z)("dromedary.knowledge.empty")), 1)) : u("", !0),
								(g(!0), d(s, null, y(S(U), (e) => (g(), d("div", {
									key: e.id,
									class: "flex items-start justify-between gap-3 border-b border-default py-2 last:border-0",
									"data-testid": `dromedary-query-${e.id}`
								}, [f("div", M, [f("p", N, x(e.question), 1), f("pre", P, x(e.query), 1)]), m(a, {
									icon: "i-lucide-trash-2",
									color: "neutral",
									variant: "ghost",
									size: "sm",
									"aria-label": S(z)("dromedary.knowledge.delete"),
									"data-testid": "dromedary-query-delete",
									onClick: (t) => Ee(e.id)
								}, null, 8, ["aria-label", "onClick"])], 8, j))), 128)),
								m(C, {
									state: S(Y),
									class: "mt-3 flex flex-wrap items-start gap-3",
									"data-testid": "dromedary-query-form",
									onSubmit: Ce
								}, {
									default: w(() => [
										m(b, {
											label: S(z)("dromedary.knowledge.question"),
											name: "question",
											error: S(Z).question?.[0],
											class: "min-w-56 flex-1"
										}, {
											default: w(() => [m(v, {
												modelValue: S(Y).question,
												"onUpdate:modelValue": i[3] ||= (e) => S(Y).question = e,
												required: "",
												class: "w-full",
												"data-testid": "dromedary-query-question"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(b, {
											label: S(z)("dromedary.knowledge.query"),
											name: "query",
											error: S(Z).query?.[0],
											class: "min-w-56 flex-1"
										}, {
											default: w(() => [m(v, {
												modelValue: S(Y).query,
												"onUpdate:modelValue": i[4] ||= (e) => S(Y).query = e,
												required: "",
												class: "w-full font-mono",
												"data-testid": "dromedary-query-query"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(a, {
											type: "submit",
											icon: "i-lucide-plus",
											class: "mt-field-label",
											"data-testid": "dromedary-query-add"
										}, {
											default: w(() => [p(x(S(z)("dromedary.knowledge.add")), 1)]),
											_: 1
										})
									]),
									_: 1
								}, 8, ["state"])
							]),
							_: 1
						}),
						m(T, { "data-testid": "dromedary-notes" }, {
							header: w(() => [f("h2", F, x(S(z)("dromedary.knowledge.notes")), 1), f("p", I, x(S(z)("dromedary.knowledge.notes_hint")), 1)]),
							default: w(() => [
								S(W).length === 0 ? (g(), d("p", L, x(S(z)("dromedary.knowledge.empty")), 1)) : u("", !0),
								(g(!0), d(s, null, y(S(W), (e) => (g(), d("div", {
									key: e.id,
									class: "flex items-start justify-between gap-3 border-b border-default py-2 last:border-0",
									"data-testid": `dromedary-note-${e.id}`
								}, [f("div", ve, [f("p", ye, x(e.table), 1), f("p", be, x(e.note), 1)]), m(a, {
									icon: "i-lucide-trash-2",
									color: "neutral",
									variant: "ghost",
									size: "sm",
									"aria-label": S(z)("dromedary.knowledge.delete"),
									"data-testid": "dromedary-note-delete",
									onClick: (t) => De(e.id)
								}, null, 8, ["aria-label", "onClick"])], 8, _e))), 128)),
								m(C, {
									state: S(X),
									class: "mt-3 flex flex-wrap items-start gap-3",
									"data-testid": "dromedary-note-form",
									onSubmit: we
								}, {
									default: w(() => [
										m(b, {
											label: S(z)("dromedary.knowledge.table"),
											name: "table",
											error: S(Z).table?.[0],
											class: "w-48"
										}, {
											default: w(() => [m(v, {
												modelValue: S(X).table,
												"onUpdate:modelValue": i[5] ||= (e) => S(X).table = e,
												required: "",
												class: "w-full font-mono",
												"data-testid": "dromedary-note-table"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(b, {
											label: S(z)("dromedary.knowledge.note"),
											name: "note",
											error: S(Z).note?.[0],
											class: "min-w-56 flex-1"
										}, {
											default: w(() => [m(v, {
												modelValue: S(X).note,
												"onUpdate:modelValue": i[6] ||= (e) => S(X).note = e,
												required: "",
												class: "w-full",
												"data-testid": "dromedary-note-note"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, ["label", "error"]),
										m(a, {
											type: "submit",
											icon: "i-lucide-plus",
											class: "mt-field-label",
											"data-testid": "dromedary-note-add"
										}, {
											default: w(() => [p(x(S(z)("dromedary.knowledge.add")), 1)]),
											_: 1
										})
									]),
									_: 1
								}, 8, ["state"])
							]),
							_: 1
						})
					]))]),
					_: 1
				}, 8, ["record"])]),
				_: 1
			});
		};
	}
});
export { R as default };
