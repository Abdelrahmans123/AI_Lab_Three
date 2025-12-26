// API endpoint
const API_URL = "api.php";

// State
let currentFilter = "all";
let reminders = [];
let reminderToDelete = null;

// DOM Elements
const reminderForm = document.getElementById("reminderForm");
const reminderInput = document.getElementById("reminderInput");
const createMessage = document.getElementById("createMessage");
const remindersList = document.getElementById("remindersList");
const emptyState = document.getElementById("emptyState");
const refreshBtn = document.getElementById("refreshBtn");
const tabButtons = document.querySelectorAll(".tab-btn");
const deleteModal = document.getElementById("deleteModal");
const deleteReminderPreview = document.getElementById("deleteReminderPreview");
const confirmDeleteBtn = document.getElementById("confirmDelete");
const cancelDeleteBtn = document.getElementById("cancelDelete");

// Statistics elements
const totalRemindersEl = document.getElementById("totalReminders");
const dailyRemindersEl = document.getElementById("dailyReminders");
const onceRemindersEl = document.getElementById("onceReminders");
const prayerRemindersEl = document.getElementById("prayerReminders");

// Initialize
document.addEventListener("DOMContentLoaded", () => {
	loadReminders();
	setupEventListeners();
});

// Setup Event Listeners
function setupEventListeners() {
	reminderForm.addEventListener("submit", handleCreateReminder);
	refreshBtn.addEventListener("click", loadReminders);

	tabButtons.forEach((btn) => {
		btn.addEventListener("click", () => {
			currentFilter = btn.dataset.filter;
			tabButtons.forEach((b) => b.classList.remove("active"));
			btn.classList.add("active");
			renderReminders();
		});
	});

	cancelDeleteBtn.addEventListener("click", closeDeleteModal);
	confirmDeleteBtn.addEventListener("click", handleConfirmDelete);

	// Close modal when clicking outside
	deleteModal.addEventListener("click", (e) => {
		if (e.target === deleteModal) {
			closeDeleteModal();
		}
	});
}

// Load Reminders
async function loadReminders() {
	try {
		refreshBtn.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Loading...';
		refreshBtn.disabled = true;

		const response = await fetch(`${API_URL}?action=list`);
		const data = await response.json();

		if (data.success) {
			reminders = data.reminders;
			renderReminders();
			updateStatistics();
		} else {
			showMessage(
				createMessage,
				data.message || "Failed to load reminders",
				"error"
			);
		}
	} catch (error) {
		console.error("Error loading reminders:", error);
		showMessage(
			createMessage,
			"Failed to load reminders. Please check your connection.",
			"error"
		);
	} finally {
		refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
		refreshBtn.disabled = false;
	}
}

// Create Reminder
async function handleCreateReminder(e) {
	e.preventDefault();

	const userInput = reminderInput.value.trim();
	if (!userInput) return;

	try {
		const submitBtn = reminderForm.querySelector(".btn-primary");
		const originalText = submitBtn.innerHTML;
		submitBtn.innerHTML = '<span class="loading"></span> Creating...';
		submitBtn.disabled = true;

		const formData = new FormData();
		formData.append("action", "create");
		formData.append("userInput", userInput);

		const response = await fetch(API_URL, {
			method: "POST",
			body: formData,
		});

		const data = await response.json();

		if (data.success) {
			showMessage(createMessage, data.message, "success");
			reminderInput.value = "";
			setTimeout(() => loadReminders(), 1000);
		} else {
			showMessage(
				createMessage,
				data.message || "Failed to create reminder",
				"error"
			);
		}

		submitBtn.innerHTML = originalText;
		submitBtn.disabled = false;
	} catch (error) {
		console.error("Error creating reminder:", error);
		showMessage(
			createMessage,
			"Failed to create reminder. Please try again.",
			"error"
		);

		const submitBtn = reminderForm.querySelector(".btn-primary");
		submitBtn.innerHTML =
			'<i class="fas fa-magic"></i> Create Reminder with AI';
		submitBtn.disabled = false;
	}
}

// Render Reminders
function renderReminders() {
	let filteredReminders = reminders;

	// Apply filter
	if (currentFilter !== "all") {
		if (currentFilter === "daily" || currentFilter === "once") {
			filteredReminders = reminders.filter(
				(r) => r.recurrence === currentFilter
			);
		} else {
			filteredReminders = reminders.filter((r) => r.category === currentFilter);
		}
	}

	if (filteredReminders.length === 0) {
		remindersList.style.display = "none";
		emptyState.classList.add("show");
	} else {
		remindersList.style.display = "grid";
		emptyState.classList.remove("show");

		remindersList.innerHTML = filteredReminders
			.map(
				(reminder) => `
            <div class="reminder-item ${reminder.category}" data-id="${
					reminder.id
				}">
                <div class="reminder-content">
                    <h3>
                        ${getCategoryIcon(reminder.category)}
                        ${escapeHtml(reminder.task)}
                    </h3>
                    <div class="reminder-meta">
                        <span class="reminder-meta-item">
                            <i class="fas fa-clock"></i>
                            ${reminder.time}
                        </span>
                        <span class="badge ${reminder.recurrence}">
                            ${
															reminder.recurrence === "daily"
																? '<i class="fas fa-redo"></i>'
																: '<i class="fas fa-calendar-check"></i>'
														}
                            ${capitalize(reminder.recurrence)}
                        </span>
                        <span class="badge ${reminder.category}">
                            ${getCategoryIcon(reminder.category)}
                            ${capitalize(reminder.category)}
                        </span>
                        <span class="reminder-meta-item">
                            <i class="fas fa-calendar-plus"></i>
                            ${formatDate(reminder.created_at)}
                        </span>
                    </div>
                </div>
                <div class="reminder-actions">
                    <button class="icon-btn delete" onclick="openDeleteModal('${
											reminder.id
										}', '${escapeHtml(reminder.task)}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `
			)
			.join("");
	}
}

// Update Statistics
function updateStatistics() {
	const total = reminders.length;
	const daily = reminders.filter((r) => r.recurrence === "daily").length;
	const once = reminders.filter((r) => r.recurrence === "once").length;
	const prayer = reminders.filter((r) => r.category === "prayer").length;

	animateNumber(totalRemindersEl, total);
	animateNumber(dailyRemindersEl, daily);
	animateNumber(onceRemindersEl, once);
	animateNumber(prayerRemindersEl, prayer);
}

// Animate Number
function animateNumber(element, targetValue) {
	const currentValue = parseInt(element.textContent) || 0;
	const duration = 500;
	const steps = 20;
	const increment = (targetValue - currentValue) / steps;
	let current = currentValue;
	let step = 0;

	const timer = setInterval(() => {
		step++;
		current += increment;
		element.textContent = Math.round(current);

		if (step >= steps) {
			element.textContent = targetValue;
			clearInterval(timer);
		}
	}, duration / steps);
}

// Delete Modal Functions
function openDeleteModal(id, task) {
	reminderToDelete = id;
	deleteReminderPreview.textContent = task;
	deleteModal.classList.add("show");
}

function closeDeleteModal() {
	reminderToDelete = null;
	deleteModal.classList.remove("show");
}

async function handleConfirmDelete() {
	if (!reminderToDelete) return;

	try {
		confirmDeleteBtn.innerHTML = '<span class="loading"></span> Deleting...';
		confirmDeleteBtn.disabled = true;

		const formData = new FormData();
		formData.append("action", "delete");
		formData.append("id", reminderToDelete);

		const response = await fetch(API_URL, {
			method: "POST",
			body: formData,
		});

		const data = await response.json();

		if (data.success) {
			closeDeleteModal();
			showMessage(createMessage, "Reminder deleted successfully!", "success");
			loadReminders();
		} else {
			showMessage(
				createMessage,
				data.message || "Failed to delete reminder",
				"error"
			);
		}

		confirmDeleteBtn.innerHTML = "Delete";
		confirmDeleteBtn.disabled = false;
	} catch (error) {
		console.error("Error deleting reminder:", error);
		showMessage(
			createMessage,
			"Failed to delete reminder. Please try again.",
			"error"
		);

		confirmDeleteBtn.innerHTML = "Delete";
		confirmDeleteBtn.disabled = false;
	}
}

// Helper Functions
function showMessage(element, message, type) {
	element.textContent = message;
	element.className = `message ${type}`;
	element.style.display = "block";

	setTimeout(() => {
		element.style.display = "none";
	}, 5000);
}

function getCategoryIcon(category) {
	return category === "prayer"
		? '<i class="fas fa-praying-hands"></i>'
		: '<i class="fas fa-tasks"></i>';
}

function capitalize(str) {
	return str.charAt(0).toUpperCase() + str.slice(1);
}

function escapeHtml(text) {
	const map = {
		"&": "&amp;",
		"<": "&lt;",
		">": "&gt;",
		'"': "&quot;",
		"'": "&#039;",
	};
	return text.replace(/[&<>"']/g, (m) => map[m]);
}

function formatDate(dateString) {
	const date = new Date(dateString);
	const now = new Date();
	const diffTime = Math.abs(now - date);
	const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

	if (diffDays === 0) {
		return "Today";
	} else if (diffDays === 1) {
		return "Yesterday";
	} else if (diffDays < 7) {
		return `${diffDays} days ago`;
	} else {
		return date.toLocaleDateString("en-US", {
			year: "numeric",
			month: "short",
			day: "numeric",
		});
	}
}
