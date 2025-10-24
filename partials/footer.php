    </div> <!-- /.container -->
    <footer>
        <p>© <?php echo date("Y"); ?> LearnWays. All rights reserved.</p>
    </footer>

    <!-- You could include common JavaScript files here -->
    <!-- <script src="<?php echo BASE_URL; ?>js/main.js"></script> -->
</body>
</html>
<?php
// Close database connection if it was opened by the script that included this footer
// (Typically, config.php is included at the top, and connection remains open until script ends or explicitly closed)
if (isset($conn) && $conn instanceof mysqli) { // Check if $conn is set and is a mysqli object
    mysqli_close($conn);
}
?>