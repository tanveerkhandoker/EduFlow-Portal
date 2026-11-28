$(document).ready(function() {
    $("#liveSearch").on("keyup", function() {
        let keyword = $(this).val();
        $.ajax({
            url: "api/ajax_search.php",
            type: "POST",
            data: { query: keyword },
            success: function(htmlRows) {
                $("#studentTableBody").html(htmlRows);
            }
        });
    });
});