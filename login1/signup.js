

let submit=document.querySelector("#submit");


function validateForm() {
  const pass = document.querySelector("#password").value;
  const passsure = document.querySelector("#passverification").value;

  if (pass !== passsure) {
    alert("Passwords do not match!");
    return false; // stop form submission
  }
 else{
  return true;
   // allow form submit
 }
}

