import { defineAtriumModule as e } from "@refactor-circus/atrium";
var t = { dromedary: {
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
		pin: "Pin",
		pin_to: "Pin to a dashboard",
		pinned: "Pinned",
		no_dashboards: "No dashboard for this source yet.",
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
	dashboards: {
		title: "Dashboards",
		empty: "No dashboards yet",
		empty_description: "Create one, then pin charts to it from an answer.",
		name: "Name",
		create: "Create",
		create_failed: "The dashboard could not be created.",
		load_failed: "The dashboards could not be loaded.",
		charts: "{count} charts",
		open: "Open"
	},
	dashboard: {
		title: "Dashboard",
		not_found: "Dashboard not found",
		load_failed: "The dashboard could not be loaded.",
		empty: "No charts pinned yet",
		empty_description: "Pin one from an answer.",
		unpin: "Unpin",
		delete: "Delete"
	}
} }, n = [
	{
		path: "/dromedary/conversations/:conversation",
		name: "dromedary-conversations-conversation",
		component: () => import("./chunks/_conversation_-D0z5haLt.js")
	},
	{
		path: "/dromedary/conversations",
		name: "dromedary-conversations",
		component: () => import("./chunks/conversations-CUoCBATF.js")
	},
	{
		path: "/dromedary/knowledge/:source",
		name: "dromedary-knowledge-source",
		component: () => import("./chunks/_source_-UFLBu0Sv.js")
	},
	{
		path: "/dromedary/knowledge",
		name: "dromedary-knowledge",
		component: () => import("./chunks/knowledge-BXQvJUKM.js")
	},
	{
		path: "/dromedary/dashboards/:dashboard",
		name: "dromedary-dashboards-dashboard",
		component: () => import("./chunks/_dashboard_-D1xMLBCJ.js")
	},
	{
		path: "/dromedary/dashboards",
		name: "dromedary-dashboards",
		component: () => import("./chunks/dashboards-FyGrQdkf.js")
	}
], r = {
	"dromedary.conversations": "dromedary-conversations",
	"dromedary.conversation": "dromedary-conversations-conversation",
	"dromedary.sources": "dromedary-knowledge",
	"dromedary.knowledge": "dromedary-knowledge-source",
	"dromedary.dashboards": "dromedary-dashboards",
	"dromedary.dashboard": "dromedary-dashboards-dashboard"
}, i = e({
	key: "dromedary",
	routes: n,
	screens: r,
	messages: { en: t }
});
export { i as default, r as screens };
