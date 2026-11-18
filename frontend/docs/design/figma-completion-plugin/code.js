// Native Figma development plugin. No network, credentials, or app data access.
// Uses recorded IDs in the existing Budget Planner file; does not rebuild or delete screens.
const STATE = {
  "pages": {
    "Design system": "0:1",
    "02 Mobile screens": "4:59",
    "03 Desktop screens": "4:60"
  },
  "vars": {
    "background": "VariableID:4:26",
    "surface": "VariableID:4:27",
    "foreground": "VariableID:4:28",
    "muted-foreground": "VariableID:4:29",
    "border": "VariableID:4:30",
    "muted": "VariableID:4:31",
    "primary": "VariableID:4:32",
    "primary-hover": "VariableID:4:33",
    "primary-foreground": "VariableID:4:34",
    "success": "VariableID:4:35",
    "warning": "VariableID:4:36",
    "destructive": "VariableID:4:37",
    "success-surface": "VariableID:4:38",
    "warning-surface": "VariableID:4:39",
    "destructive-surface": "VariableID:4:40",
    "space/0": "VariableID:4:42",
    "space/4": "VariableID:4:43",
    "space/8": "VariableID:4:44",
    "space/12": "VariableID:4:45",
    "space/16": "VariableID:4:46",
    "space/24": "VariableID:4:47",
    "space/32": "VariableID:4:48",
    "space/48": "VariableID:4:49",
    "space/64": "VariableID:4:50",
    "radius/8": "VariableID:4:51",
    "radius/12": "VariableID:4:52"
  },
  "styles": {
    "caption": "S:1eb03cd8aa11dbdac0576e112522667b4fa0e11d,",
    "body": "S:4f20ec56c5a9066898c32d329d5286f422c563e9,",
    "label": "S:82dabf77ebd44a5f560a335ab90fe60146ef1800,",
    "body-lg": "S:8f8752bc6f1be0b84a8361c09d645cbf532b4c58,",
    "heading": "S:b608adfce0c4a4020d03e698fc855155fa5e2ce8,",
    "display": "S:9e18a9f4affdb301e40c817300ffa44da90bec57,"
  },
  "collections": [
    {
      "id": "VariableCollectionId:4:2",
      "name": "Primitives",
      "modes": [
        {
          "name": "Value",
          "modeId": "4:0"
        }
      ]
    },
    {
      "id": "VariableCollectionId:4:25",
      "name": "Budget Planner Semantic",
      "modes": [
        {
          "name": "Light",
          "modeId": "4:1"
        }
      ]
    },
    {
      "id": "VariableCollectionId:4:41",
      "name": "Layout and type",
      "modes": [
        {
          "name": "Value",
          "modeId": "4:2"
        }
      ]
    }
  ],
  "fileKey": "bWsu6BXZqsZPPSh13AbvJS",
  "sessionId": "24a758d5-af0d-479e-bdee-9399a0ebd740",
  "components": {
    "Button": "5:154",
    "Input": "5:195",
    "CurrencyInput": "5:216",
    "CategoryChip": "5:220",
    "ExpenseRow": "5:227",
    "SummaryStat": "5:238",
    "StatusBadge": "5:242",
    "Progress": "5:262",
    "Toast": "5:269",
    "EmptyState": "5:275",
    "ChartContainer": "5:282",
    "SidebarItem": "5:285",
    "BottomNav": "5:298",
    "Tabs": "5:337",
    "CalendarDay": "5:343",
    "TableRow": "5:345"
  },
  "icons": {
    "Wallet": "5:21",
    "House": "5:25",
    "Receipt": "5:30",
    "CalendarDays": "5:42",
    "ChartColumn": "5:48",
    "Ellipsis": "5:53",
    "Plus": "5:57",
    "Check": "5:60",
    "TriangleAlert": "5:65",
    "CircleAlert": "5:70",
    "Search": "5:74",
    "ChevronLeft": "5:77",
    "ChevronRight": "5:80",
    "ChevronDown": "5:83",
    "Eye": "5:87",
    "LockKeyhole": "5:92",
    "WifiOff": "5:101",
    "Download": "5:106",
    "ArrowLeft": "5:110",
    "X": "5:114",
    "Utensils": "5:119",
    "Bus": "5:128",
    "BookOpen": "5:132",
    "Settings": "5:136",
    "Sun": "5:147",
    "Moon": "5:150",
    "LoaderCircle": "5:153"
  },
  "darkVars": {
    "background": "VariableID:5:3",
    "surface": "VariableID:5:4",
    "foreground": "VariableID:5:5",
    "muted-foreground": "VariableID:5:6",
    "border": "VariableID:5:7",
    "muted": "VariableID:5:8",
    "primary": "VariableID:5:9",
    "primary-hover": "VariableID:5:10",
    "primary-foreground": "VariableID:5:11",
    "success": "VariableID:5:12",
    "warning": "VariableID:5:13",
    "destructive": "VariableID:5:14",
    "success-surface": "VariableID:5:15",
    "warning-surface": "VariableID:5:16",
    "destructive-surface": "VariableID:5:17"
  },
  "sets": [
    {
      "id": "5:154",
      "name": "Button",
      "variants": 20
    },
    {
      "id": "5:195",
      "name": "Input",
      "variants": 4
    },
    {
      "id": "5:220",
      "name": "CategoryChip",
      "variants": 3
    },
    {
      "id": "5:242",
      "name": "StatusBadge",
      "variants": 3
    },
    {
      "id": "5:285",
      "name": "SidebarItem",
      "variants": 2
    }
  ],
  "darkCollection": "VariableCollectionId:5:2",
  "mobileAuth": {
    "Register": "7:42",
    "Login": "7:83",
    "Email verification": "7:108",
    "Forgot password": "7:126",
    "Reset code": "7:144",
    "Reset password": "7:161",
    "Onboarding — Allowance": "7:183",
    "Onboarding — Meal days": "7:208",
    "Onboarding — Review": "7:246"
  },
  "mobileApp": {
    "Dashboard": "8:244",
    "Daily Budget": "8:113",
    "Weekly Summary": "8:369",
    "Monthly Planner": "8:630",
    "Expenses": "8:836",
    "Add expense": "8:954",
    "Edit expense": "8:1049",
    "Expense filters": "8:1142",
    "Reports": "8:507",
    "Settings": "8:1228",
    "More": "8:1338"
  },
  "desktopAuth": {
    "Register": "8:1479",
    "Login": "8:1536",
    "Email verification": "8:1577",
    "Forgot password": "8:1611",
    "Reset code": "8:1645",
    "Reset password": "8:1678",
    "Onboarding — Allowance": "8:1716",
    "Onboarding — Meal days": "8:1757",
    "Onboarding — Review": "8:1811"
  },
  "desktopApp": {
    "Dashboard": "8:1873",
    "Daily Budget": "8:2017",
    "Weekly Summary": "8:2151",
    "Monthly Planner": "8:2418",
    "Expenses": "8:2627",
    "Add expense": "8:2748",
    "Edit expense": "8:2846",
    "Expense filters": "8:2942",
    "Reports": "8:2292",
    "Settings": "8:3029",
    "More": "8:3142"
  }
};
const SVGS = {"Wallet":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-wallet\" aria-hidden=\"true\"><path d=\"M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1\"></path><path d=\"M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4\"></path></svg>","House":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-house lucide-home\" aria-hidden=\"true\"><path d=\"M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8\"></path><path d=\"M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z\"></path></svg>","Receipt":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-receipt\" aria-hidden=\"true\"><path d=\"M12 17V7\"></path><path d=\"M16 8h-6a2 2 0 0 0 0 4h4a2 2 0 0 1 0 4H8\"></path><path d=\"M4 3a1 1 0 0 1 1-1 1.3 1.3 0 0 1 .7.2l.933.6a1.3 1.3 0 0 0 1.4 0l.934-.6a1.3 1.3 0 0 1 1.4 0l.933.6a1.3 1.3 0 0 0 1.4 0l.933-.6a1.3 1.3 0 0 1 1.4 0l.934.6a1.3 1.3 0 0 0 1.4 0l.933-.6A1.3 1.3 0 0 1 19 2a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1 1.3 1.3 0 0 1-.7-.2l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.934.6a1.3 1.3 0 0 1-1.4 0l-.933-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-1.4 0l-.934-.6a1.3 1.3 0 0 0-1.4 0l-.933.6a1.3 1.3 0 0 1-.7.2 1 1 0 0 1-1-1z\"></path></svg>","CalendarDays":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-calendar-days\" aria-hidden=\"true\"><path d=\"M8 2v3\"></path><path d=\"M16 2v3\"></path><rect x=\"3\" y=\"3\" width=\"18\" height=\"18\" rx=\"2\"></rect><path d=\"M3 9h18\"></path><path d=\"M8 13h.01\"></path><path d=\"M12 13h.01\"></path><path d=\"M16 13h.01\"></path><path d=\"M8 17h.01\"></path><path d=\"M12 17h.01\"></path><path d=\"M16 17h.01\"></path></svg>","ChartColumn":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-chart-column lucide-bar-chart-3\" aria-hidden=\"true\"><path d=\"M3 3v16a2 2 0 0 0 2 2h16\"></path><path d=\"M18 17V9\"></path><path d=\"M13 17V5\"></path><path d=\"M8 17v-3\"></path></svg>","Ellipsis":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-ellipsis lucide-more-horizontal\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"1\"></circle><circle cx=\"19\" cy=\"12\" r=\"1\"></circle><circle cx=\"5\" cy=\"12\" r=\"1\"></circle></svg>","Plus":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-plus\" aria-hidden=\"true\"><path d=\"M5 12h14\"></path><path d=\"M12 5v14\"></path></svg>","Check":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-check\" aria-hidden=\"true\"><path d=\"M20 6 9 17l-5-5\"></path></svg>","TriangleAlert":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-triangle-exclamation-point lucide-alert-triangle lucide-triangle-alert\" aria-hidden=\"true\"><path d=\"m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3\"></path><path d=\"M12 9v4\"></path><path d=\"M12 17h.01\"></path></svg>","CircleAlert":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-circle-exclamation-point lucide-alert-circle lucide-circle-alert\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"10\"></circle><line x1=\"12\" x2=\"12\" y1=\"8\" y2=\"12\"></line><line x1=\"12\" x2=\"12.01\" y1=\"16\" y2=\"16\"></line></svg>","Search":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-search\" aria-hidden=\"true\"><path d=\"m21 21-4.34-4.34\"></path><circle cx=\"11\" cy=\"11\" r=\"8\"></circle></svg>","ChevronLeft":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-chevron-left\" aria-hidden=\"true\"><path d=\"m15 18-6-6 6-6\"></path></svg>","ChevronRight":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-chevron-right\" aria-hidden=\"true\"><path d=\"m9 18 6-6-6-6\"></path></svg>","ChevronDown":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-chevron-down\" aria-hidden=\"true\"><path d=\"m6 9 6 6 6-6\"></path></svg>","Eye":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-eye\" aria-hidden=\"true\"><path d=\"M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0\"></path><circle cx=\"12\" cy=\"12\" r=\"3\"></circle></svg>","LockKeyhole":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-lock-keyhole\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"16\" r=\"1\"></circle><rect x=\"3\" y=\"10\" width=\"18\" height=\"12\" rx=\"2\"></rect><path d=\"M7 10V7a5 5 0 0 1 10 0v3\"></path></svg>","WifiOff":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-wifi-off\" aria-hidden=\"true\"><path d=\"M12 20h.01\"></path><path d=\"M8.5 16.429a5 5 0 0 1 7 0\"></path><path d=\"M5 12.859a10 10 0 0 1 5.17-2.69\"></path><path d=\"M19 12.859a10 10 0 0 0-2.007-1.523\"></path><path d=\"M2 8.82a15 15 0 0 1 4.177-2.643\"></path><path d=\"M22 8.82a15 15 0 0 0-11.288-3.764\"></path><path d=\"m2 2 20 20\"></path></svg>","Download":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-download\" aria-hidden=\"true\"><path d=\"M12 15V3\"></path><path d=\"M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4\"></path><path d=\"m7 10 5 5 5-5\"></path></svg>","ArrowLeft":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-arrow-left\" aria-hidden=\"true\"><path d=\"m12 19-7-7 7-7\"></path><path d=\"M19 12H5\"></path></svg>","X":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-x\" aria-hidden=\"true\"><path d=\"M18 6 6 18\"></path><path d=\"m6 6 12 12\"></path></svg>","Utensils":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-utensils lucide-fork-knife\" aria-hidden=\"true\"><path d=\"M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2\"></path><path d=\"M7 2v20\"></path><path d=\"M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7\"></path></svg>","Bus":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-bus\" aria-hidden=\"true\"><path d=\"M8 6v6\"></path><path d=\"M15 6v6\"></path><path d=\"M2 12h19.6\"></path><path d=\"M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3\"></path><circle cx=\"7\" cy=\"18\" r=\"2\"></circle><path d=\"M9 18h5\"></path><circle cx=\"16\" cy=\"18\" r=\"2\"></circle></svg>","BookOpen":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-book-open\" aria-hidden=\"true\"><path d=\"M12 5v16\"></path><path d=\"M20.001 19A2 2 0 0022 17V5a2 2 0 00-1.999-2L16 3.002A5 5 0 0012 5a5 5 0 00-4-2H4a2 2 0 00-2 2v12a2 2 0 001.999 2H8a5 5 0 014 2 5 5 0 014-2z\"></path></svg>","Settings":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-settings\" aria-hidden=\"true\"><path d=\"M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915\"></path><circle cx=\"12\" cy=\"12\" r=\"3\"></circle></svg>","Sun":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-sun\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"12\" r=\"4\"></circle><path d=\"M12 2v2\"></path><path d=\"M12 20v2\"></path><path d=\"m4.93 4.93 1.41 1.41\"></path><path d=\"m17.66 17.66 1.41 1.41\"></path><path d=\"M2 12h2\"></path><path d=\"M20 12h2\"></path><path d=\"m6.34 17.66-1.41 1.41\"></path><path d=\"m19.07 4.93-1.41 1.41\"></path></svg>","Moon":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-moon\" aria-hidden=\"true\"><path d=\"M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401\"></path></svg>","LoaderCircle":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-loader-circle lucide-loader-2\" aria-hidden=\"true\"><path d=\"M21 12a9 9 0 1 1-6.219-8.56\"></path></svg>","CalendarRange":"<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"20\" height=\"20\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"#171C1B\" stroke-width=\"1.75\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"lucide lucide-calendar-range\" aria-hidden=\"true\"><rect x=\"3\" y=\"3\" width=\"18\" height=\"18\" rx=\"2\"></rect><path d=\"M16 2v3\"></path><path d=\"M3 9h18\"></path><path d=\"M8 2v3\"></path><path d=\"M17 13h-6\"></path><path d=\"M13 17H7\"></path><path d=\"M7 13h.01\"></path><path d=\"M17 17h.01\"></path></svg>"};

const PREFIX = 'Completion / ';
const colors = {background:'#f5f4ed',surface:'#fbfaf5',foreground:'#122b2a',muted:'#dbece7','muted-foreground':'#52645f',border:'#869b92',primary:'#17675f','primary-foreground':'#ffffff',sidebar:'#122b2a'};
const rgb = hex => ({r:parseInt(hex.slice(1,3),16)/255,g:parseInt(hex.slice(3,5),16)/255,b:parseInt(hex.slice(5,7),16)/255});
const paint = hex => [{type:'SOLID',color:rgb(hex)}];
const textOf = n => n.findAll(x=>x.type==='TEXT').map(x=>x.characters);
let FONT = 'Inter';
let BUTTON = null;
function text(s,w=342,size=14,bold=false,color=colors.foreground) {
 const n=figma.createText(); n.fontName={family:FONT,style:bold?'Medium':'Regular'}; n.fontSize=size;
 n.characters=s; n.fills=paint(color); n.resize(w,n.height); n.textAutoResize='HEIGHT'; n.lineHeight={unit:'PERCENT',value:145}; return n;
}
function vertical(name,w,children,gap=16,padding=0) {
 const n=figma.createFrame(); n.name=name; n.layoutMode='VERTICAL'; n.primaryAxisSizingMode='AUTO';
 n.counterAxisSizingMode='FIXED'; n.resize(w,100); n.itemSpacing=gap;
 n.paddingTop=n.paddingBottom=n.paddingLeft=n.paddingRight=padding; n.fills=[];
 for(const child of children)n.appendChild(child); return n;
}
function button(label,w=342,primary=true) {
 if(BUTTON){const c=BUTTON.children.find(n=>n.name==='Variant='+(primary?'Primary':'Secondary')+', State=Default');const n=c.createInstance();const key=Object.keys(n.componentProperties).find(k=>k.startsWith('Label#'));if(key)n.setProperties({[key]:label});n.name=label;n.resize(w,48);return n;}
 const n=vertical(label,w,[text(label,w-32,14,true,primary?'#ffffff':colors.primary)],8,16);
 n.fills=paint(primary?colors.primary:colors.surface); n.cornerRadius=8;
 n.strokes=paint(primary?colors.primary:colors.border); n.strokeWeight=1; n.minHeight=48; return n;
}
function callout(message,w=342) {
 const n=vertical('Status message',w,[text(message,w-32)],8,16); n.fills=paint(colors.muted);n.cornerRadius=12;return n;
}
async function connect(node,target) {
 if(node&&target)await node.setReactionsAsync([{trigger:{type:'ON_CLICK'},actions:[{type:'NODE',destinationId:target.id,navigation:'NAVIGATE',transition:null,preserveScrollPosition:false}]}]);
}
function findLabel(root,label) {
 return root.findOne(n=>n.type==='INSTANCE'&&(n.name==='Action/'+label||n.name===label||textOf(n).some(t=>t===label)));
}
function area(page,name,x,y) {
 let s=page.children.find(n=>n.name===PREFIX+name); if(s)return {node:s,exists:true};
 s=figma.createSection();s.name=PREFIX+name;s.x=x;s.y=y;page.appendChild(s);return {node:s,exists:false};
}
function addRoot(section,root,index,cols=4) {
 section.appendChild(root);root.x=24+(index%cols)*(root.width+48);root.y=48+Math.floor(index/cols)*(root.height+64);
}
function fitSection(section) {
 const w=Math.max(400,...section.children.map(n=>n.x+n.width+24));
 const h=Math.max(200,...section.children.map(n=>n.y+n.height+24));section.resizeWithoutConstraints(w,h);
}
function adaptIcons(root,icons) {
 const map={'Dashboard':'House','Overview':'House','Expenses':'Receipt','Planner':'CalendarDays','Reports':'ChartColumn','More':'Ellipsis','Daily Budget':'Utensils','Weekly Summary':'CalendarRange','Settings':'Settings'};
 for(const nav of root.findAll(n=>n.type==='INSTANCE'&&n.name.startsWith('Nav/'))) {
  const label=nav.name.slice(4),icon=nav.findOne(n=>n.type==='INSTANCE');
  if(icon&&icons[map[label]])icon.swapComponent(icons[map[label]]);
 }
 for(const n of root.findAll(n=>n.type==='INSTANCE'&&n.name==='Progress')) {
  const pct=textOf(n).find(s=>s.endsWith('%')),track=n.children.find(c=>c.name==='Track');
  if(pct&&track?.children[0]){track.resize(n.width,8);track.children[0].resize(Math.max(1,n.width*parseFloat(pct)/100),8);}
 }
}
function compact(root) {
 const header=root.children.find(n=>n.name==='Header'); if(header)header.y=24;
 const viewport=root.children.find(n=>n.name==='Content viewport');
 if(viewport){viewport.y=80;viewport.resize(viewport.width,root.height-224);}
 for(const n of root.findAll(n=>n.type==='FRAME'&&n.layoutMode==='VERTICAL')) {
  if(n.itemSpacing>16)n.itemSpacing=16;
 }
 const sidebar=root.findOne(n=>n.name==='Sidebar');
 if(sidebar){
  sidebar.x=24;sidebar.y=24;sidebar.fills=paint(colors.sidebar);sidebar.cornerRadius=12;
  sidebar.paddingTop=sidebar.paddingBottom=sidebar.paddingLeft=sidebar.paddingRight=16;
  sidebar.primaryAxisSizingMode='FIXED';sidebar.resize(256,root.height-48);
  for(const t of sidebar.findAll(n=>n.type==='TEXT'))t.fills=paint('#fbfaf5');
  for(const n of sidebar.findAll(n=>n.type==='VECTOR'||n.type==='LINE'))if(n.strokes?.length)n.strokes=paint('#acd8cf');
  for(const n of sidebar.findAll(n=>n.type==='INSTANCE'&&n.name.startsWith('Nav/')))n.fills=paint(textOf(n).includes(root.name.replace('Desktop / ',''))?'#25453f':colors.sidebar);
 }
 const intro=root.findOne(n=>n.name==='Auth introduction');
 if(intro){intro.x=80;intro.y=112;intro.itemSpacing=16;}
}
async function wireScreens(map) {
 const by=async key=>typeof map[key]==='string'?await figma.getNodeByIdAsync(map[key]):map[key];
 const flows=[
 ['Register','Create account','Email verification'],['Register','Sign up with Google','Onboarding — Allowance'],
 ['Login','Log in','Dashboard'],['Email verification','Verify email','Onboarding — Allowance'],
 ['Forgot password','Send reset code','Reset code'],['Reset code','Continue','Reset password'],
 ['Reset password','Save new password','Login'],['Onboarding — Allowance','Continue','Onboarding — Meal days'],
 ['Onboarding — Meal days','Review your plan','Onboarding — Review'],['Onboarding — Review','Go to dashboard','Dashboard'],
 ['Dashboard','Add expense','Add expense'],['Add expense','Save expense','Saved expense'],
 ['Edit expense','Save changes','Saved expense'],['Expense filters','Apply filters','Expenses'],
 ['Dashboard','View weekly summary','Weekly Summary'],['Dashboard','View all expenses','Expenses'],
 ['Saved expense','View weekly summary','Weekly Summary'],['Weekly Summary','Monthly report','Reports'],
 ['More','Daily Budget','Daily Budget'],['More','Weekly Summary','Weekly Summary'],['More','Settings','Settings']
 ];
 for(const [source,label,target] of flows){const a=await by(source),b=await by(target);if(a&&b)await connect(findLabel(a,label)||a.findOne(n=>n.type==='TEXT'&&n.characters===label),b);}
 for(const key of Object.keys(map)){const root=await by(key);if(!root)continue;
  for(const nav of root.findAll(n=>n.name.startsWith('Nav/'))){const label=nav.name.slice(4);await connect(nav,await by(label==='Planner'?'Monthly Planner':label));}
  const bottom=root.findOne(n=>n.name==='Bottom tabs');
  if(bottom)for(const item of bottom.children[0].children)await connect(item,await by(item.name==='Planner'?'Monthly Planner':item.name));
 }
}
async function makeStates(page,map,desktop) {
 const a=area(page,'States',0,desktop?18000:9000);if(a.exists)return;
 const keys=['Register','Login','Email verification','Onboarding — Allowance','Dashboard','Daily Budget','Weekly Summary','Monthly Planner','Expenses','Reports','Settings'];
 const states=['Empty','Loading','Error','Offline','Success','Validation'];
 const empty={Register:'Complete the form to create your account.',Login:'Enter your email and password.',Dashboard:'Set your monthly allowance to begin.',Expenses:'No expenses match this view. Add a purchase or clear filters.',Reports:'No recorded expenses for this month. Your plan is still available.'};
 for(let r=0;r<keys.length;r++)for(let c=0;c<states.length;c++){
  const source=await figma.getNodeByIdAsync(map[keys[r]]);if(!source)continue;
  const root=source.clone();root.name=keys[r]+' / '+states[c];a.node.appendChild(root);root.x=24+c*(root.width+40);root.y=48+r*(root.height+64);
  const viewport=root.children.find(n=>n.name==='Content viewport');if(!viewport)continue;
  const w=viewport.width,state=states[c];let panel;
  if(['Empty','Loading','Error'].includes(state)){
   for(const child of [...viewport.children])child.remove();
   if(state==='Loading'){
    const bars=[70,44,120,44].map(h=>{const n=figma.createRectangle();n.resize(w,h);n.cornerRadius=8;n.fills=paint(colors.muted);return n;});
    panel=vertical('Skeleton / '+keys[r],w,[text('Loading '+keys[r].toLowerCase()+'…',w),...bars]);
   }else panel=vertical(state+' / '+keys[r],w,[text(state==='Empty'?'Nothing here yet':'This view could not load',w,24,true),text(state==='Empty'?(empty[keys[r]]||'Complete your setup to view this information.'):'Your saved information has not been changed. Try again.',w),button(state==='Empty'?'Continue':'Try again',w)]);
   viewport.appendChild(panel);
  }else{
   const body=viewport.children[0];if(!body)continue;
   panel=callout(state==='Offline'?'Offline. Last synced 17 June, 12:20 PM. Connect before saving changes.':state==='Success'?'Saved. Your information is up to date.':'Check the highlighted field before continuing.',w);
   if(body.type==='FRAME'&&body.layoutMode==='VERTICAL')body.insertChild(0,panel);
   if(state==='Offline')for(const b of root.findAll(n=>n.type==='INSTANCE'&&n.name.startsWith('Action/')))b.opacity=0.5;
   if(state==='Validation'){
    const field=root.findOne(n=>n.type==='INSTANCE'&&n.name.startsWith('Field/'));
    if(field){try{field.setProperties({State:'Error',Hint:'Check this value and try again.'});const hint=field.children[2];if(hint)hint.visible=true;}catch{}}
   }
  }
 }
 fitSection(a.node);
}
async function makePrototype(page,map,desktop) {
 const a=area(page,'Prototype',0,desktop?14000:6000);if(a.exists)return;
 const keys=['Onboarding — Allowance','Onboarding — Meal days','Onboarding — Review','Dashboard','Add expense','Saved expense','Weekly Summary','Reports'];const copies={};
 for(const key of keys){const source=await figma.getNodeByIdAsync(map[key]||map.Dashboard);const copy=source.clone();copy.name='Prototype / '+key;copies[key]=copy;addRoot(a.node,copy,Object.keys(copies).length-1);}
 const saved=copies['Saved expense'],vp=saved.children.find(n=>n.name==='Content viewport');if(vp?.children[0])vp.children[0].insertChild(0,callout('Expense saved. The example purchase is included in the sample monthly total.',vp.width));
 const week=copies['Weekly Summary'],weekBody=week.children.find(n=>n.name==='Content viewport')?.children[0];
 if(weekBody)weekBody.insertChild(0,button('Monthly report',Math.min(342,weekBody.width),false));
 await wireScreens(copies);
 page.flowStartingPoints=[...page.flowStartingPoints,{nodeId:copies[keys[0]].id,name:'Budget Planner · '+(desktop?'Desktop':'Mobile')+' main flow'}];
 fitSection(a.node);
}
async function makeDark(page,map,desktop) {
 const a=area(page,'Dark previews',0,desktop?32000:22000);if(a.exists)return;
 const remap=Object.fromEntries(Object.keys(STATE.darkVars).map(k=>[STATE.vars[k],STATE.darkVars[k]]));
 const darkVariables={};for(const id of Object.values(STATE.darkVars))darkVariables[id]=await figma.variables.getVariableByIdAsync(id);
 for(let i=0;i<Object.keys(map).length;i++){
  const key=Object.keys(map)[i],source=await figma.getNodeByIdAsync(map[key]);if(!source)continue;
  const root=source.clone();root.name='Dark / '+key;addRoot(a.node,root,i);
  for(const n of [root,...root.findAll(()=>true)])for(const prop of ['fills','strokes']){
   if(!Array.isArray(n[prop]))continue;
   n[prop]=n[prop].map(p=>p.type==='SOLID'&&remap[p.boundVariables?.color?.id]?figma.variables.setBoundVariableForPaint(p,'color',darkVariables[remap[p.boundVariables.color.id]]):p);
  }
 }
 fitSection(a.node);
}
async function main() {
 const system=await figma.getNodeByIdAsync(STATE.pages['Design system']);
 if(!system||!await figma.getNodeByIdAsync(STATE.mobileAuth.Register))throw Error('Open the recorded Budget Planner Figma file before running this plugin.');
 const fonts=(await figma.listAvailableFontsAsync()).map(f=>f.fontName);
 if(fonts.some(f=>f.family==='Geist'&&f.style==='Regular')&&fonts.some(f=>f.family==='Geist'&&f.style==='Medium'))FONT='Geist';
 await Promise.all(['Regular','Medium'].map(style=>figma.loadFontAsync({family:FONT,style})));
 await figma.setCurrentPageAsync(system);
 BUTTON=await figma.getNodeByIdAsync(STATE.components.Button);
 const icons={};for(const [key,id] of Object.entries(STATE.icons))icons[key]=await figma.getNodeByIdAsync(id);
 if(!icons.CalendarRange){
  const svg=figma.createNodeFromSvg(SVGS.CalendarRange);const c=figma.createComponent();c.name=PREFIX+'Lucide/CalendarRange';c.resize(20,20);while(svg.children.length)c.appendChild(svg.children[0]);svg.remove();icons.CalendarRange=c;c.x=1120;c.y=2000;
 }
 const cover=area(system,'Cover',0,0);
 if(!cover.exists){const n=vertical('Budget Planner',960,[text('Budget Planner',900,40,true),text('A compact, responsive allowance planner for students in the Philippines.',900,24),text('Manual sign-up + Google. Plan and actual money remain separate. Current landing layout preserved.',900),text('Light / dark tokens · reusable components · mobile 390 × 844 · desktop 1440',900),text('Prototype uses sample data. It does not connect to Google, email or your account.',900)],24,24);cover.node.appendChild(n);n.x=24;n.y=48;fitSection(cover.node);}
 const foundation=area(system,'Foundations',1100,0);
 if(!foundation.exists){const n=vertical('Foundations and handoff',960,[text('Foundations',900,40,true),text('Geist where available, Inter fallback. Six sizes: 12 / 14 / 16 / 24 / 40 px. 4 / 8 px spacing grid. Controls 8 px radius, containers 12 px.',900),text('Background #F5F4ED · surface #FBFAF5 · sidebar #122B2A · primary #17675F · border #869B92.',900),text('Use semantic status colors only with text and an icon. On track below 80%; Near limit at 80–100%; Over budget above 100%.',900),text('Mobile tabs; desktop sidebar. Minimum target 44 × 44 px. Inputs retain visible labels. No decorative motion.',900),text('Token collections are paired Light and Dark because Starter exposes one mode per collection. CSS uses the same semantic names under .dark.',900),text('Currency: tabular lining numerals, two decimals, right-aligned in rows. CSS: font-variant-numeric: tabular-nums lining-nums.',900),text('Recharts: category BarChart and time-series LineChart. Provide exact values, labeled axes and an adjacent text table. Do not use color as the only key.',900),text('One primary action per screen; progressive disclosure for filters, weekdays and advanced preferences. Preserve 200% text zoom without truncation.',900)],24,24);foundation.node.appendChild(n);n.x=24;n.y=48;fitSection(foundation.node);}
 for(const [pageKey,authKey,appKey,desktop] of [['02 Mobile screens','mobileAuth','mobileApp',false],['03 Desktop screens','desktopAuth','desktopApp',true]]){
  const page=await figma.getNodeByIdAsync(STATE.pages[pageKey]);await figma.setCurrentPageAsync(page);
  const map={...STATE[authKey],...STATE[appKey]};
  for(const id of Object.values(map)){const root=await figma.getNodeByIdAsync(id);adaptIcons(root,icons);compact(root);}
  await wireScreens(map);await makePrototype(page,map,desktop);await makeStates(page,map,desktop);await makeDark(page,map,desktop);
 }
 await figma.setCurrentPageAsync(system);
 figma.viewport.scrollAndZoomIntoView([cover.node]);
 figma.closePlugin('Updated compact layouts, distinct navigation icons, prototype links, states and dark previews. Inspect the file before publishing.');
}
main().catch(e=>figma.closePlugin('Completion stopped: '+e.message));
