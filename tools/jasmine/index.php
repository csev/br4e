<?php

require_once "../config.php";
require_once "assignments.php";

use \Tsugi\Core\LTIX;

// Initialize LTI if we received a launch. If this was a non-LTI GET,
// then $USER will be null (i.e. anonymous)
$LTI = LTIX::session_start();

require_once "../common/assignment-from-request.php";

$_SESSION['GSRF'] = 10;
$_SESSION['RECORD_ATTEMPT_GSRF'] = 50;

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HTML Autograder Prototype</title>
    <style>
        body {
            margin: 0;
            padding: 12px;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            color: #222;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
        }

        .header {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
            padding: 12px;
            margin-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            font-size: 22px;
        }

        .header p {
            margin: 6px 0 0;
            color: #555;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .panel {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
            padding: 10px;
            display: flex;
            flex-direction: column;
            min-height: 380px;
        }

        .panel h2 {
            margin: 0 0 8px;
            font-size: 17px;
        }

        .file-label {
            font-weight: bold;
            margin: 4px 0;
            font-size: 13px;
            color: #444;
        }

        textarea {
            width: 100%;
            box-sizing: border-box;
            flex: 1;
            resize: vertical;
            min-height: 300px;
            font-family: Menlo, Monaco, Consolas, "Courier New", monospace;
            font-size: 13px;
            line-height: 1.4;
            border: 1px solid #bbb;
            border-radius: 6px;
            padding: 8px;
        }

        .editor-short {
            min-height: 120px;
            flex: 0;
        }

        .controls {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        button {
            border: none;
            border-radius: 6px;
            background: #0050a8;
            color: #fff;
            padding: 8px 14px;
            cursor: pointer;
            font-size: 14px;
        }

        button:hover {
            background: #003f86;
        }

        .toggle-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            color: #333;
        }

        .preview-wrap {
            margin-top: 10px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
            padding: 10px;
        }

        #studentPreview {
            width: 100%;
            height: 220px;
            border: 1px solid #bbb;
            border-radius: 6px;
            background: #fff;
        }

        .results {
            margin-top: 10px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
            padding: 10px;
        }

        .validation {
            margin-top: 10px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
            padding: 10px;
        }

        .result-pass {
            color: #0f5f26;
        }

        .result-fail {
            color: #b00020;
        }

        .result-list {
            margin: 8px 0 0;
            padding-left: 18px;
        }

        .validation-detail {
            margin-left: 18px;
            list-style-type: circle;
            font-size: 13px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>HTML Autograder (Jasmine Prototype)</h1>
        <p>Students edit index.html and style.css on the left, checks on the right, then click Grade.</p>
    </div>

    <div class="grid">
        <div class="panel">
            <h2>Student Files</h2>
            <label class="file-label" for="studentHtml">index.html</label>
            <textarea id="studentHtml"><!DOCTYPE html>
<html>
<head>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h1 id="title">Hello CA4E</h1>
  <p class="lead">Styled text</p>
</body>
</html></textarea>
            <label class="file-label" for="studentCss">style.css</label>
            <textarea id="studentCss" class="editor-short">.lead {
  color: rgb(255, 0, 0);
  font-weight: 700;
}</textarea>
        </div>

        <div class="panel">
            <h2>Jasmine Checks</h2>
            <label class="file-label" for="jasmineChecks">checks.js</label>
            <textarea id="jasmineChecks">describe("Student CSS checks", function () {
  it("includes a .lead element", function () {
    const lead = studentDocument.querySelector(".lead");
    expect(lead).not.toBeNull();
  });

  it("applies red text to .lead", function () {
    const lead = studentDocument.querySelector(".lead");
    expect(lead).not.toBeNull();
    const style = studentWindow.getComputedStyle(lead);
    expect(style.color).toBe("rgb(255, 0, 0)");
  });

  it("applies bold weight to .lead", function () {
    const lead = studentDocument.querySelector(".lead");
    expect(lead).not.toBeNull();
    const style = studentWindow.getComputedStyle(lead);
    expect(parseInt(style.fontWeight, 10)).toBeGreaterThanOrEqual(700);
  });
});</textarea>
        </div>
    </div>

    <div class="controls">
        <button id="gradeBtn">Grade</button>
        <button id="validateBtn" type="button">Validate HTML</button>
        <label class="toggle-label">
            <input type="checkbox" id="strictA11yMode">
            Strict accessibility (axe-core)
        </label>
        <span id="gradeStatus">Ready</span>
    </div>

    <div class="preview-wrap">
        <h2>Rendered Student HTML</h2>
        <iframe id="studentPreview" title="Student HTML Preview"></iframe>
    </div>

    <div class="validation">
        <h2>Browser Validation</h2>
        <div id="validationSummary">No validation run yet.</div>
        <ul id="validationList" class="result-list"></ul>
    </div>

    <div class="results">
        <h2>Results</h2>
        <div id="resultSummary">No grading run yet.</div>
        <ul id="resultList" class="result-list"></ul>
    </div>
</div>

<script src="https://unpkg.com/jasmine-core@5.1.1/lib/jasmine-core/jasmine.js"></script>
<script>
(function () {
    const ltiGradePassback = <?php echo $toolLtiGradePassback ? 'true' : 'false'; ?>;

    function submitGradeToLMS(grade) {
        if (!ltiGradePassback) {
            alert('🎉 Excellent work! You completed the assignment successfully.');
            return;
        }
        const formData = new FormData();
        formData.append('grade', grade);
        formData.append('code', 'HTML_GRADER_COMPLETED');

        fetch('<?php echo addSession($CFG->wwwroot . '/api/grade-submit.php'); ?>', {
            method: 'POST',
            body: formData
        })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.status === 'success') {
                    alert('🎉 Excellent work! Your assignment has been completed successfully and your grade has been submitted to the LMS.');
                } else {
                    alert('⚠️ Grade submission failed: ' + data.detail + '\n\nYour assignment was completed successfully, but the grade could not be sent to the LMS. Please contact your instructor.');
                }
            })
            .catch(function (error) {
                alert('⚠️ Grade submission error: ' + error.message + '\n\nYour assignment was completed successfully, but there was a technical error sending the grade to the LMS. Please contact your instructor.');
            });
    }

    const studentHtmlEl = document.getElementById("studentHtml");
    const studentCssEl = document.getElementById("studentCss");
    const checksEl = document.getElementById("jasmineChecks");
    const gradeBtn = document.getElementById("gradeBtn");
    const validateBtn = document.getElementById("validateBtn");
    const strictA11yModeEl = document.getElementById("strictA11yMode");
    const gradeStatus = document.getElementById("gradeStatus");
    const previewFrame = document.getElementById("studentPreview");
    const validationSummary = document.getElementById("validationSummary");
    const validationList = document.getElementById("validationList");
    const resultSummary = document.getElementById("resultSummary");
    const resultList = document.getElementById("resultList");
    const AXE_SCRIPT_URL = "https://cdnjs.cloudflare.com/ajax/libs/axe-core/4.10.2/axe.min.js";

    function getCombinedStudentHtml() {
        const html = studentHtmlEl.value;
        const css = studentCssEl.value;
        const styleBlock = "<style>\n" + css + "\n</style>\n";
        const linkStyleRegex = /<link[^>]*href\s*=\s*["']style\.css["'][^>]*>/i;

        // If student HTML explicitly references style.css, replace that tag.
        if (linkStyleRegex.test(html)) {
            return html.replace(linkStyleRegex, styleBlock.trim());
        }

        if (html.indexOf("</head>") !== -1) {
            return html.replace("</head>", styleBlock + "</head>");
        }

        if (html.indexOf("<html") !== -1) {
            return html.replace(/<html[^>]*>/i, function (match) {
                return match + "\n<head>\n" + styleBlock + "</head>\n";
            });
        }

        return "<!DOCTYPE html><html><head>\n" + styleBlock + "</head><body>\n" + html + "\n</body></html>";
    }

    function renderStudentHtml() {
        previewFrame.srcdoc = getCombinedStudentHtml();
    }

    function renderStudentHtmlAndWait() {
        return new Promise(function (resolve) {
            function onLoad() {
                previewFrame.removeEventListener("load", onLoad);
                resolve();
            }
            previewFrame.addEventListener("load", onLoad);
            previewFrame.srcdoc = getCombinedStudentHtml();
        });
    }

    function clearResults() {
        resultSummary.textContent = "";
        resultSummary.className = "";
        resultList.innerHTML = "";
    }

    function clearValidation() {
        validationSummary.textContent = "";
        validationSummary.className = "";
        validationList.innerHTML = "";
    }

    function appendResult(text, passed) {
        const item = document.createElement("li");
        item.textContent = text;
        item.className = passed ? "result-pass" : "result-fail";
        resultList.appendChild(item);
    }

    function appendValidation(text, passed, isDetail) {
        const item = document.createElement("li");
        item.textContent = text;
        item.className = passed ? "result-pass" : "result-fail";
        if (isDetail) {
            item.classList.add("validation-detail");
        }
        validationList.appendChild(item);
    }

    async function ensureAxeCoreLoaded() {
        const frameWindow = previewFrame.contentWindow;
        const frameDocument = previewFrame.contentDocument;
        if (!frameWindow || !frameDocument) {
            throw new Error("Preview frame is not ready for axe-core.");
        }
        if (frameWindow.axe) {
            return;
        }

        await new Promise(function (resolve, reject) {
            const script = frameDocument.createElement("script");
            script.src = AXE_SCRIPT_URL;
            script.onload = resolve;
            script.onerror = function () {
                reject(new Error("Unable to load axe-core script in preview frame."));
            };
            frameDocument.head.appendChild(script);
        });
    }

    async function runBrowserValidation() {
        clearValidation();
        const rawHtml = studentHtmlEl.value;
        const combinedHtml = getCombinedStudentHtml();
        const parser = new DOMParser();
        const parsed = parser.parseFromString(combinedHtml, "text/html");
        let failures = 0;
        const voidTags = new Set([
            "area", "base", "br", "col", "embed", "hr", "img", "input",
            "link", "meta", "param", "source", "track", "wbr"
        ]);

        function check(condition, passText, failText) {
            if (condition) {
                appendValidation("PASS: " + passText, true);
            } else {
                appendValidation("FAIL: " + failText, false);
                failures += 1;
            }
        }

        function checkTagBalanceAndNesting(html) {
            const tagRegex = /<\/?([a-zA-Z][a-zA-Z0-9:-]*)\b[^>]*>/g;
            const stack = [];
            const problems = [];
            let match;

            while ((match = tagRegex.exec(html)) !== null) {
                const fullTag = match[0];
                const tagName = match[1].toLowerCase();
                const isClosing = fullTag.startsWith("</");
                const isSelfClosing = /\/\s*>$/.test(fullTag);

                if (voidTags.has(tagName) || isSelfClosing) {
                    continue;
                }

                if (!isClosing) {
                    stack.push(tagName);
                    continue;
                }

                if (stack.length === 0) {
                    problems.push("Closing </" + tagName + "> has no matching opening tag.");
                    continue;
                }

                const expected = stack[stack.length - 1];
                if (expected !== tagName) {
                    problems.push("Mismatched nesting: expected </" + expected + "> but found </" + tagName + ">.");
                    stack.pop();
                } else {
                    stack.pop();
                }
            }

            while (stack.length > 0) {
                const unclosed = stack.pop();
                problems.push("Unclosed <" + unclosed + "> tag.");
            }

            return problems;
        }

        check(/^\s*<!doctype html>/i.test(rawHtml), "DOCTYPE is present in index.html", "Missing <!DOCTYPE html> in index.html");
        check(!!parsed.querySelector("html"), "<html> element is present", "Missing <html> element");
        check(!!parsed.querySelector("head"), "<head> element is present", "Missing <head> element");
        check(!!parsed.querySelector("body"), "<body> element is present", "Missing <body> element");
        check(/<link[^>]*href\s*=\s*["']style\.css["'][^>]*>/i.test(rawHtml), "index.html links style.css", "index.html does not include <link ... href=\"style.css\">");

        const nestingProblems = checkTagBalanceAndNesting(rawHtml);
        if (nestingProblems.length === 0) {
            appendValidation("PASS: Opening and closing tags are balanced and properly nested.", true);
        } else {
            failures += 1;
            appendValidation("FAIL: Found tag balance/nesting issue(s).", false);
            nestingProblems.forEach(function (problem) {
                appendValidation(" - " + problem, false);
            });
        }

        // Lightweight accessibility checks
        check(!!parsed.documentElement.getAttribute("lang"), "<html> has a lang attribute", "Missing lang attribute on <html>");

        const h1s = parsed.querySelectorAll("h1");
        check(h1s.length > 0, "Page includes at least one <h1>", "Missing <h1> heading");

        const headingLevels = Array.from(parsed.querySelectorAll("h1,h2,h3,h4,h5,h6")).map(function (h) {
            return parseInt(h.tagName.substring(1), 10);
        });
        let headingOrderOk = true;
        for (let i = 1; i < headingLevels.length; i++) {
            if (headingLevels[i] - headingLevels[i - 1] > 1) {
                headingOrderOk = false;
                break;
            }
        }
        check(headingOrderOk, "Heading levels are in a reasonable order", "Heading levels skip too far (for example h1 directly to h3)");

        const imgs = Array.from(parsed.querySelectorAll("img"));
        const missingAlt = imgs.filter(function (img) {
            return !img.hasAttribute("alt");
        });
        check(missingAlt.length === 0, "All <img> tags include alt text", "Some <img> tags are missing alt attributes");

        const formControls = Array.from(parsed.querySelectorAll("input:not([type='hidden']), select, textarea"));
        const unlabeledControls = formControls.filter(function (control) {
            const ariaLabel = control.getAttribute("aria-label");
            const ariaLabelledBy = control.getAttribute("aria-labelledby");
            if (ariaLabel || ariaLabelledBy) return false;
            if (control.id && parsed.querySelector("label[for='" + control.id + "']")) return false;
            return !control.closest("label");
        });
        check(unlabeledControls.length === 0, "Form controls have labels", "Some form controls are missing associated labels");

        const anchors = Array.from(parsed.querySelectorAll("a[href]"));
        const unnamedAnchors = anchors.filter(function (a) {
            const text = (a.textContent || "").trim();
            const ariaLabel = (a.getAttribute("aria-label") || "").trim();
            return text.length === 0 && ariaLabel.length === 0;
        });
        check(unnamedAnchors.length === 0, "Links have accessible names", "Some links have no text or aria-label");

        const buttons = Array.from(parsed.querySelectorAll("button, input[type='button'], input[type='submit'], input[type='reset']"));
        const unnamedButtons = buttons.filter(function (button) {
            const text = (button.textContent || "").trim();
            const valueText = (button.getAttribute("value") || "").trim();
            const ariaLabel = (button.getAttribute("aria-label") || "").trim();
            return text.length === 0 && valueText.length === 0 && ariaLabel.length === 0;
        });
        check(unnamedButtons.length === 0, "Buttons have accessible names", "Some buttons have no visible text/value or aria-label");

        if (strictA11yModeEl.checked) {
            appendValidation("INFO: Running strict accessibility checks with axe-core...", true);
            try {
                await renderStudentHtmlAndWait();
                await ensureAxeCoreLoaded();
                const axeResults = await previewFrame.contentWindow.axe.run(previewFrame.contentDocument, {
                    runOnly: {
                        type: "tag",
                        values: ["wcag2a", "wcag2aa"]
                    }
                });

                if (axeResults.violations.length === 0) {
                    appendValidation("PASS: axe-core found no WCAG 2 A/AA violations.", true);
                } else {
                    failures += axeResults.violations.length;
                    appendValidation("FAIL: axe-core found " + axeResults.violations.length + " WCAG violation(s).", false);
                    function buildElementLabel(selector) {
                        if (!selector) return "(unknown element)";
                        let el = null;
                        try {
                            el = parsed.querySelector(selector);
                        } catch (e) {
                            el = null;
                        }
                        if (!el) {
                            return selector;
                        }

                        const tag = el.tagName.toLowerCase();
                        const id = el.id ? "#" + el.id : "";
                        const className = (el.className && typeof el.className === "string")
                            ? "." + el.className.trim().split(/\s+/).filter(Boolean).slice(0, 2).join(".")
                            : "";
                        const text = (el.textContent || "").replace(/\s+/g, " ").trim().slice(0, 40);
                        return text ? tag + id + className + " \"" + text + "\"" : tag + id + className;
                    }

                    axeResults.violations.slice(0, 10).forEach(function (violation) {
                        const impact = violation.impact ? " (" + violation.impact + ")" : "";
                        appendValidation(" - " + violation.id + impact + ": " + violation.help, false);
                        violation.nodes.slice(0, 3).forEach(function (node) {
                            const target = (node.target && node.target.length > 0) ? node.target[0] : "";
                            const label = buildElementLabel(target);
                            const failure = (node.failureSummary || "")
                                .split("\n")
                                .map(function (line) { return line.trim(); })
                                .filter(Boolean)[0] || "See rule details above.";
                            if (violation.id === "color-contrast") {
                                appendValidation("contrast element: " + label, false, true);
                            } else {
                                appendValidation("element: " + label, false, true);
                            }
                            appendValidation("hint: " + failure, false, true);
                            if (target) {
                                appendValidation("selector: " + target, false, true);
                            }
                        });
                        if (violation.nodes.length > 3) {
                            appendValidation("... additional matching elements omitted.", false, true);
                        }
                    });
                    if (axeResults.violations.length > 10) {
                        appendValidation(" - ... additional violations omitted for brevity.", false);
                    }
                }
            } catch (err) {
                failures += 1;
                appendValidation("FAIL: Strict axe-core check could not run: " + err.message, false);
            }
        }

        if (failures === 0) {
            validationSummary.textContent = "Validation passed: structure and accessibility checks look good.";
            validationSummary.className = "result-pass";
        } else {
            validationSummary.textContent = "Validation found " + failures + " issue(s).";
            validationSummary.className = "result-fail";
        }
    }

    function runGrade() {
        clearResults();
        gradeStatus.textContent = "Running checks...";
        renderStudentHtml();

        setTimeout(function () {
            const jasmineCore = jasmineRequire.core(jasmineRequire);
            const env = jasmineCore.getEnv();
            env.clearReporters();
            env.configure({ random: false });

            const jasmineInterface = jasmineRequire.interface(jasmineCore, env);
            const specResults = [];

            env.addReporter({
                specDone: function (result) {
                    specResults.push(result);
                },
                jasmineDone: function () {
                    const total = specResults.length;
                    const failed = specResults.filter(function (s) { return s.status === "failed"; });
                    const passed = total - failed.length;

                    if (failed.length === 0) {
                        resultSummary.textContent = "PASS: " + passed + " / " + total + " checks passed.";
                        resultSummary.className = "result-pass";
                    } else {
                        resultSummary.textContent = "FAIL: " + passed + " passed, " + failed.length + " failed.";
                        resultSummary.className = "result-fail";
                    }

                    specResults.forEach(function (spec) {
                        if (spec.status === "passed") {
                            appendResult("PASS: " + spec.fullName, true);
                            return;
                        }
                        const details = spec.failedExpectations.map(function (e) {
                            return e.message;
                        }).join(" | ");
                        appendResult("FAIL: " + spec.fullName + " -> " + details, false);
                    });

                    gradeStatus.textContent = "Done";

                    if (failed.length === 0 && total > 0) {
                        submitGradeToLMS(1.0);
                    }
                }
            });

            const studentDocument = previewFrame.contentDocument;
            const studentWindow = previewFrame.contentWindow;

            try {
                const names = Object.keys(jasmineInterface).concat(["studentDocument", "studentWindow"]);
                const values = Object.keys(jasmineInterface).map(function (k) { return jasmineInterface[k]; })
                    .concat([studentDocument, studentWindow]);
                const checksRunner = new Function(...names, checksEl.value);
                checksRunner(...values);
                env.execute();
            } catch (err) {
                resultSummary.textContent = "Error while running checks: " + err.message;
                resultSummary.className = "result-fail";
                appendResult("Check script error: " + err.message, false);
                gradeStatus.textContent = "Error";
            }
        }, 50);
    }

    renderStudentHtml();
    gradeBtn.addEventListener("click", runGrade);
    validateBtn.addEventListener("click", async function () {
        validateBtn.disabled = true;
        try {
            await runBrowserValidation();
        } finally {
            validateBtn.disabled = false;
        }
    });
    studentHtmlEl.addEventListener("input", renderStudentHtml);
    studentCssEl.addEventListener("input", renderStudentHtml);
})();
</script>
</body>
</html>
