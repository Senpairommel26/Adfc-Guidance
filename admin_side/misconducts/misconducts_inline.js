// Shared misconducts inline loader for search pages
function showMisconductsRecordInline(backLabel) {
    var contentArea = document.querySelector('.content-area');
    if (!contentArea) return;
    // Hide all direct children except the sidebar
    Array.from(contentArea.children).forEach(function(child) {
        if (!child.classList.contains('misconducts-inline-container')) {
            child.style.display = 'none';
        }
    });
    var misconductsDiv = document.querySelector('.misconducts-inline-container');
    if (!misconductsDiv) {
        misconductsDiv = document.createElement('div');
        misconductsDiv.className = 'misconducts-inline-container';
        misconductsDiv.innerHTML = '<div style="text-align:right;margin-bottom:18px;"><button class="action-btn secondary-btn" id="back-to-search-btn">'+backLabel+'</button></div><iframe src="../misconducts/record.php" style="width:100%;min-height:700px;border:none;border-radius:12px;background:#fff;"></iframe>';
        contentArea.appendChild(misconductsDiv);
    }
    misconductsDiv.style.display = '';
    var backBtn = misconductsDiv.querySelector('#back-to-search-btn');
    if (backBtn) {
        backBtn.onclick = function() {
            misconductsDiv.style.display = 'none';
            Array.from(contentArea.children).forEach(function(child) {
                if (child !== misconductsDiv) child.style.display = '';
            });
        };
    }
}
